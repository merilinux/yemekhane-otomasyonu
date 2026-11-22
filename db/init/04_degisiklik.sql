-- =====================================================================
-- Yemekhane Otomasyonu · Migration 04 · Değişiklik talebi (Aşama 4)
--   1. Yarım porsiyon: öğle ve akşamda seçilebilir, ücret tam fiyatın %60'ı.
--      Kahvaltıda yarım porsiyon yoktur. Geçmiş rezervasyonlar tam porsiyon sayılır.
--   2. Alerjen uyarısı: kullanıcı profilinde alerjenlerini seçer.
--
-- Çalışan sistemde KAYNAKTA çalıştırılır; replikaya replikasyonla geçer:
--   docker compose exec -T mysql-primary mysql -uroot -pyemekhane_kok yemekhane < db/init/04_degisiklik.sql
-- Windows PowerShell 5.1'de "<" yoktur ve Get-Content | ile aktarmak Türkçe karakterleri
-- bozar (çıkış kodlaması UTF-8 değildir). Dosyayı bayt olarak aktarmak için cmd kullanın:
--   cmd /c "docker compose exec -T mysql-primary mysql -uroot -pyemekhane_kok yemekhane < db\init\04_degisiklik.sql"
-- Sıfırdan kurulumda db/init içinde 01 ve 02'den sonra otomatik çalışır.
-- Mevcut veriyi silmez ya da değiştirmez; iki kez çalıştırılırsa da hata vermez.
-- =====================================================================
SET NAMES utf8mb4;
USE yemekhane;

-- ---------------------------------------------------------------------
-- 1a. Öğünlere yarım porsiyon oranı
--     NULL = o öğünde yarım porsiyon yok (kahvaltı). Oran tek yerde tutulur;
--     hem yordam ücreti hesaplarken hem arayüz fiyatı gösterirken bunu kullanır.
-- ---------------------------------------------------------------------
SET @var := (SELECT COUNT(*) FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ogunler' AND COLUMN_NAME = 'yarim_porsiyon_orani');
-- Sütun varsa MODIFY ile tanımı yeniden yazılır; böylece dosya tekrar çalıştırıldığında
-- da sütun bu tanıma (açıklama dahil) getirilir.
SET @sql := CONCAT('ALTER TABLE ogunler ', IF(@var = 0, 'ADD', 'MODIFY'),
  ' COLUMN yarim_porsiyon_orani DECIMAL(3,2) NULL',
  ' COMMENT ''yarım porsiyon ücreti / tam ücret; NULL ise yarım porsiyon yok''');
PREPARE komut FROM @sql; EXECUTE komut; DEALLOCATE PREPARE komut;

UPDATE ogunler SET yarim_porsiyon_orani = 0.60 WHERE id IN (2, 3);   -- Öğle, Akşam
UPDATE ogunler SET yarim_porsiyon_orani = NULL WHERE id = 1;         -- Kahvaltı

-- ---------------------------------------------------------------------
-- 1b. Rezervasyonlara porsiyon
--     DEFAULT 'tam' sayesinde mevcut (geçmiş) tüm rezervasyonlar tam porsiyon olur.
-- ---------------------------------------------------------------------
SET @var := (SELECT COUNT(*) FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'rezervasyonlar' AND COLUMN_NAME = 'porsiyon');
SET @sql := IF(@var = 0,
  'ALTER TABLE rezervasyonlar ADD COLUMN porsiyon ENUM(''tam'',''yarim'') NOT NULL DEFAULT ''tam'' AFTER durum',
  'DO 0');
PREPARE komut FROM @sql; EXECUTE komut; DEALLOCATE PREPARE komut;

-- ---------------------------------------------------------------------
-- 2. Kullanıcı alerjenleri (kullanıcı ile alerjen arasında çoka çok ilişki)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS kullanici_alerjenleri (
    kullanici_id  INT UNSIGNED     NOT NULL,
    alerjen_id    TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (kullanici_id, alerjen_id),
    CONSTRAINT fk_ka_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE,
    CONSTRAINT fk_ka_alerjen   FOREIGN KEY (alerjen_id)   REFERENCES alerjenler (id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. sp_rezervasyon_yap · porsiyon parametresi eklendi
--    sp_rezervasyon_yap(kullanici_id, menu_id, porsiyon)   porsiyon: 'tam' | 'yarim'
--    Dönen satır: rezervasyon_id, ucret, bakiye  (değişmedi)
--    Yeni hata mesajları: 'Geçersiz porsiyon.', 'Bu öğünde yarım porsiyon yoktur.'
--    İptal yordamı değişmedi: iade, rezervasyonda kayıtlı ücret (r.ucret) kadardır.
-- ---------------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_rezervasyon_yap;

DELIMITER $$
CREATE PROCEDURE sp_rezervasyon_yap(
    IN p_kullanici_id INT UNSIGNED,
    IN p_menu_id      INT UNSIGNED,
    IN p_porsiyon     VARCHAR(5)
)
BEGIN
    DECLARE v_rol          VARCHAR(10)  DEFAULT NULL;
    DECLARE v_aktif        TINYINT      DEFAULT NULL;
    DECLARE v_bakiye       DECIMAL(10,2) DEFAULT NULL;
    DECLARE v_son          DATETIME     DEFAULT NULL;
    DECLARE v_kapasite     INT          DEFAULT NULL;
    DECLARE v_ogr_fiyat    DECIMAL(8,2) DEFAULT NULL;
    DECLARE v_per_fiyat    DECIMAL(8,2) DEFAULT NULL;
    DECLARE v_yarim_oran   DECIMAL(3,2) DEFAULT NULL;
    DECLARE v_ucret        DECIMAL(8,2) DEFAULT NULL;
    DECLARE v_dolu         INT          DEFAULT 0;
    DECLARE v_mevcut_id    INT UNSIGNED DEFAULT NULL;
    DECLARE v_mevcut_durum VARCHAR(12)  DEFAULT NULL;
    DECLARE v_rez_id       INT UNSIGNED DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    DECLARE CONTINUE HANDLER FOR NOT FOUND BEGIN END;

    SET p_porsiyon = COALESCE(p_porsiyon, 'tam');
    IF p_porsiyon NOT IN ('tam', 'yarim') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Geçersiz porsiyon.';
    END IF;

    START TRANSACTION;

    -- Kullanıcı satırını kilitle (eşzamanlı bakiye işlemlerine karşı)
    SELECT rol, aktif, bakiye INTO v_rol, v_aktif, v_bakiye
      FROM kullanicilar WHERE id = p_kullanici_id FOR UPDATE;
    IF v_rol IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kullanıcı bulunamadı.';
    END IF;
    IF v_aktif = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hesabınız pasif durumda.';
    END IF;

    -- Menü satırını kilitle (eşzamanlı kapasite kontrolüne karşı)
    SELECT TIMESTAMP(m.tarih, o.son_saat), yh.kapasite, m.ogrenci_fiyati, m.personel_fiyati, o.yarim_porsiyon_orani
      INTO v_son, v_kapasite, v_ogr_fiyat, v_per_fiyat, v_yarim_oran
      FROM menuler m
      JOIN ogunler o       ON o.id  = m.ogun_id
      JOIN yemekhaneler yh ON yh.id = m.yemekhane_id
     WHERE m.id = p_menu_id
       FOR UPDATE;
    IF v_son IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Menü bulunamadı.';
    END IF;
    IF NOW() >= v_son THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bu menü için rezervasyon süresi doldu.';
    END IF;
    IF p_porsiyon = 'yarim' AND v_yarim_oran IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bu öğünde yarım porsiyon yoktur.';
    END IF;

    SELECT id, durum INTO v_mevcut_id, v_mevcut_durum
      FROM rezervasyonlar
     WHERE kullanici_id = p_kullanici_id AND menu_id = p_menu_id
       FOR UPDATE;
    IF v_mevcut_durum IN ('aktif', 'kullanildi') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bu menü için zaten rezervasyonunuz var.';
    END IF;

    SELECT COUNT(*) INTO v_dolu
      FROM rezervasyonlar
     WHERE menu_id = p_menu_id AND durum IN ('aktif', 'kullanildi');
    IF v_dolu >= v_kapasite THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Yemekhane kapasitesi dolu.';
    END IF;

    SET v_ucret = IF(v_rol = 'ogrenci', v_ogr_fiyat, v_per_fiyat);
    IF p_porsiyon = 'yarim' THEN
        SET v_ucret = ROUND(v_ucret * v_yarim_oran, 2);
    END IF;
    IF v_bakiye < v_ucret THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bakiye yetersiz.';
    END IF;

    IF v_mevcut_id IS NULL THEN
        INSERT INTO rezervasyonlar (kullanici_id, menu_id, durum, porsiyon, ucret)
        VALUES (p_kullanici_id, p_menu_id, 'aktif', p_porsiyon, v_ucret);
        SET v_rez_id = LAST_INSERT_ID();
    ELSE
        -- Daha önce iptal edilmiş kayıt yeni porsiyon ve ücretle yeniden etkinleşir
        UPDATE rezervasyonlar
           SET durum = 'aktif', porsiyon = p_porsiyon, ucret = v_ucret, olusturma = NOW(),
               iptal_zamani = NULL, kullanma_zamani = NULL
         WHERE id = v_mevcut_id;
        SET v_rez_id = v_mevcut_id;
    END IF;

    UPDATE kullanicilar SET bakiye = bakiye - v_ucret WHERE id = p_kullanici_id;

    INSERT INTO bakiye_hareketleri (kullanici_id, tur, tutar, rezervasyon_id, aciklama)
    VALUES (p_kullanici_id, 'rezervasyon', -v_ucret, v_rez_id,
            IF(p_porsiyon = 'yarim', 'Rezervasyon (yarım porsiyon)', 'Rezervasyon'));

    COMMIT;

    SELECT v_rez_id AS rezervasyon_id, v_ucret AS ucret, v_bakiye - v_ucret AS bakiye;
END$$
DELIMITER ;
