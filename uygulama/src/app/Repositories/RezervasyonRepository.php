<?php
declare(strict_types=1);

namespace App\Repositories;

final class RezervasyonRepository extends Depo
{
    /** Para hareketi içerir: stored procedure kaynakta çağrılır. */
    public function yap(int $kullaniciId, int $menuId, string $porsiyon): array
    {
        // Porsiyonun geçerliliği ve kahvaltıda yarım porsiyon olmaması yordamda kontrol edilir
        return $this->yordamCagir('sp_rezervasyon_yap', [$kullaniciId, $menuId, $porsiyon]);
    }

    public function iptal(int $kullaniciId, int $rezervasyonId): array
    {
        return $this->yordamCagir('sp_rezervasyon_iptal', [$kullaniciId, $rezervasyonId]);
    }

    /** Kullanıcının rezervasyonları; iptal edilebilir mi bilgisini veritabanı saatiyle hesaplar. */
    public function kullanicininRezervasyonlari(int $kullaniciId): array
    {
        return $this->satirlar(
            'SELECT r.id, r.durum, r.porsiyon, r.ucret, r.olusturma, r.kullanma_zamani, r.iptal_zamani,
                    m.id AS menu_id, m.tarih, o.ad AS ogun, y.ad AS yemekhane,
                    TIMESTAMP(m.tarih, o.son_saat) AS son_saat,
                    (r.durum = "aktif" AND NOW() < TIMESTAMP(m.tarih, o.son_saat)) AS iptal_edilebilir,
                    (d.id IS NOT NULL) AS degerlendirildi
               FROM rezervasyonlar r
               JOIN menuler m      ON m.id = r.menu_id
               JOIN ogunler o      ON o.id = m.ogun_id
               JOIN yemekhaneler y ON y.id = m.yemekhane_id
               LEFT JOIN degerlendirmeler d ON d.menu_id = r.menu_id AND d.kullanici_id = r.kullanici_id
              WHERE r.kullanici_id = ?
              ORDER BY m.tarih DESC, o.sira DESC',
            [$kullaniciId]
        );
    }
}
