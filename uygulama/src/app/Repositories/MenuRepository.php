<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\MenuOnbellek;

/**
 * Menü sorguları. Okumalar replikadan yapılır; hazır view'lar (v_menu_detay,
 * v_menu_doluluk) kullanılır.
 */
final class MenuRepository extends Depo
{
    public function yemekhaneler(): array
    {
        return $this->satirlar('SELECT id, ad, konum, kapasite FROM yemekhaneler ORDER BY id');
    }

    public function ogunler(): array
    {
        return $this->satirlar('SELECT id, ad, sira, TIME_FORMAT(son_saat, "%H:%i") AS son_saat FROM ogunler ORDER BY sira');
    }

    /**
     * Bir yemekhanenin belirli gün ve öğündeki menüsü.
     * Dönen dizi: menü bilgisi + yemekler + toplam kalori (yoksa null).
     * Sonuç Redis'te önbelleklenir (Aşama 3).
     */
    public function menuDetay(int $yemekhaneId, string $tarih, int $ogunId): ?array
    {
        // Önce Redis'e bakılır; yoksa veritabanından (replika) okunup önbelleğe yazılır
        return MenuOnbellek::getir(
            MenuOnbellek::anahtar($yemekhaneId, $tarih, $ogunId),
            $tarih,
            fn () => $this->menuOlustur($this->satirlar(
                'SELECT d.menu_id, d.tarih, d.yemekhane, d.ogun, d.rezervasyon_son, d.ogrenci_fiyati, d.personel_fiyati,
                        ROUND(d.ogrenci_fiyati * o.yarim_porsiyon_orani, 2)  AS yarim_ogrenci_fiyati,
                        ROUND(d.personel_fiyati * o.yarim_porsiyon_orani, 2) AS yarim_personel_fiyati,
                        d.yemek_id, d.yemek, d.kategori, d.kalori, d.vejetaryen, d.alerjenler, d.alerjen_idler
                   FROM v_menu_detay d
                   JOIN ogunler o ON o.id = d.ogun_id
                  WHERE d.yemekhane_id = ? AND d.tarih = ? AND d.ogun_id = ?
                  ORDER BY d.kategori_sira, d.yemek',
                [$yemekhaneId, $tarih, $ogunId]
            ))
        );
    }

    /** View satırlarını tek bir menü yapısına dönüştürür; toplam kaloriyi hesaplar. */
    private function menuOlustur(array $yemekler): ?array
    {
        if ($yemekler === []) {
            return null;
        }
        $ilk = $yemekler[0];
        return [
            'surum'           => MenuOnbellek::SURUM,
            'menu_id'         => (int)$ilk['menu_id'],
            'tarih'           => $ilk['tarih'],
            'yemekhane'       => $ilk['yemekhane'],
            'ogun'            => $ilk['ogun'],
            'rezervasyon_son' => $ilk['rezervasyon_son'],
            'ogrenci_fiyati'  => $ilk['ogrenci_fiyati'],
            'personel_fiyati' => $ilk['personel_fiyati'],
            'yarim_ogrenci_fiyati'  => $ilk['yarim_ogrenci_fiyati'],   // null: bu öğünde yarım porsiyon yok
            'yarim_personel_fiyati' => $ilk['yarim_personel_fiyati'],
            'toplam_kalori'   => array_sum(array_map(fn ($y) => (int)$y['kalori'], $yemekler)),
            'yemekler'        => $yemekler,
        ];
    }

    /**
     * Kullanıcının seçtiği alerjenleri içeren yemekleri işaretler (Aşama 4).
     * Menü önbellekten herkes için aynı gelir; uyarı kullanıcıya göre burada eklenir.
     */
    public function alerjenUyarisiEkle(?array $menu, array $kullaniciAlerjenIdleri): ?array
    {
        if ($menu === null) {
            return null;
        }
        $menu['uyari_sayisi'] = 0;
        foreach ($menu['yemekler'] as &$y) {
            $yemekAlerjenleri = $y['alerjen_idler'] ? array_map('intval', explode(',', $y['alerjen_idler'])) : [];
            $y['uyari'] = array_intersect($yemekAlerjenleri, $kullaniciAlerjenIdleri) !== [];
            $menu['uyari_sayisi'] += (int)$y['uyari'];
        }
        return $menu;
    }

    /**
     * Bugünden itibaren 7 günlük menüler: boş yer, kullanıcının rolüne göre fiyat,
     * son saat geçti mi (veritabanı saatine göre) ve kullanıcının rezervasyon durumu.
     */
    public function haftalik(int $yemekhaneId, int $kullaniciId, string $rol): array
    {
        $satirlar = $this->satirlar(
            'SELECT d.menu_id, d.tarih, d.ogun_id, d.ogun, d.kapasite, d.bos_yer, d.rezervasyon_son,
                    IF(:rol = "ogrenci", m.ogrenci_fiyati, m.personel_fiyati) AS fiyat,
                    ROUND(IF(:rol2 = "ogrenci", m.ogrenci_fiyati, m.personel_fiyati) * o.yarim_porsiyon_orani, 2) AS yarim_fiyat,
                    EXISTS (SELECT 1 FROM menu_yemekleri my
                              JOIN yemek_alerjenleri ya    ON ya.yemek_id = my.yemek_id
                              JOIN kullanici_alerjenleri ka ON ka.alerjen_id = ya.alerjen_id
                             WHERE my.menu_id = d.menu_id AND ka.kullanici_id = :kullanici2) AS alerjen_uyarisi,
                    (NOW() >= d.rezervasyon_son) AS suresi_doldu,
                    r.durum AS rezervasyon_durumu,
                    (SELECT GROUP_CONCAT(md.yemek ORDER BY md.kategori_sira, md.yemek SEPARATOR ", ")
                       FROM v_menu_detay md WHERE md.menu_id = d.menu_id) AS yemekler,
                    (SELECT SUM(md.kalori) FROM v_menu_detay md WHERE md.menu_id = d.menu_id) AS toplam_kalori
               FROM v_menu_doluluk d
               JOIN menuler m ON m.id = d.menu_id
               JOIN ogunler o ON o.id = d.ogun_id
               LEFT JOIN rezervasyonlar r ON r.menu_id = d.menu_id AND r.kullanici_id = :kullanici
              WHERE d.yemekhane_id = :yemekhane
                AND d.tarih BETWEEN CURDATE() AND CURDATE() + INTERVAL 6 DAY
              ORDER BY d.tarih, o.sira',
            ['rol' => $rol, 'rol2' => $rol, 'kullanici' => $kullaniciId, 'kullanici2' => $kullaniciId, 'yemekhane' => $yemekhaneId]
        );

        // Günlere göre grupla: ['2026-11-18' => [öğün satırları...], ...]
        $gunler = [];
        foreach ($satirlar as $s) {
            $gunler[$s['tarih']][] = $s;
        }
        return $gunler;
    }
}
