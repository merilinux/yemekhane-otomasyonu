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
                'SELECT menu_id, tarih, yemekhane, ogun, rezervasyon_son, ogrenci_fiyati, personel_fiyati,
                        yemek_id, yemek, kategori, kalori, vejetaryen, alerjenler, alerjen_idler
                   FROM v_menu_detay
                  WHERE yemekhane_id = ? AND tarih = ? AND ogun_id = ?
                  ORDER BY kategori_sira, yemek',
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
            'menu_id'         => (int)$ilk['menu_id'],
            'tarih'           => $ilk['tarih'],
            'yemekhane'       => $ilk['yemekhane'],
            'ogun'            => $ilk['ogun'],
            'rezervasyon_son' => $ilk['rezervasyon_son'],
            'ogrenci_fiyati'  => $ilk['ogrenci_fiyati'],
            'personel_fiyati' => $ilk['personel_fiyati'],
            'toplam_kalori'   => array_sum(array_map(fn ($y) => (int)$y['kalori'], $yemekler)),
            'yemekler'        => $yemekler,
        ];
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
            ['rol' => $rol, 'kullanici' => $kullaniciId, 'yemekhane' => $yemekhaneId]
        );

        // Günlere göre grupla: ['2026-11-18' => [öğün satırları...], ...]
        $gunler = [];
        foreach ($satirlar as $s) {
            $gunler[$s['tarih']][] = $s;
        }
        return $gunler;
    }
}
