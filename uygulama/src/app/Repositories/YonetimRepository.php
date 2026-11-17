<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\IsHatasi;
use App\Core\MenuOnbellek;
use App\Core\Oturum;
use PDOException;
use Throwable;

final class YonetimRepository extends Depo
{
    /** Menü bazında doluluk ve ortalama puan (rapor: replikadan). */
    public function menuRaporu(string $baslangic, string $bitis): array
    {
        return $this->satirlar(
            'SELECT d.menu_id, d.tarih, d.yemekhane, d.ogun, d.kapasite, d.rezerve, d.bos_yer,
                    d.doluluk_yuzde, p.oy_sayisi, p.ortalama_puan
               FROM v_menu_doluluk d
               JOIN v_menu_puan p ON p.menu_id = d.menu_id
               JOIN ogunler o     ON o.id = d.ogun_id
              WHERE d.tarih BETWEEN ? AND ?
              ORDER BY d.tarih DESC, d.yemekhane_id, o.sira',
            [$baslangic, $bitis]
        );
    }

    /** Menü formunda seçilecek yemekler, kategori sırasıyla. */
    public function yemekler(): array
    {
        return $this->satirlar(
            'SELECT y.id, y.ad, y.kalori, y.vejetaryen, k.ad AS kategori
               FROM yemekler y JOIN yemek_kategorileri k ON k.id = y.kategori_id
              ORDER BY k.sira, y.ad'
        );
    }

    /** Düzenlenecek menü. Yönetici kendi yazdığını hemen görsün diye kaynaktan okunur. */
    public function menu(int $menuId): ?array
    {
        $st = $this->yazma()->prepare(
            'SELECT id, yemekhane_id, tarih, ogun_id, ogrenci_fiyati, personel_fiyati FROM menuler WHERE id = ?'
        );
        $st->execute([$menuId]);
        $menu = $st->fetch();
        if (!$menu) {
            return null;
        }
        $st = $this->yazma()->prepare('SELECT yemek_id FROM menu_yemekleri WHERE menu_id = ?');
        $st->execute([$menuId]);
        $menu['yemek_idler'] = array_map('intval', $st->fetchAll(\PDO::FETCH_COLUMN));
        return $menu;
    }

    /**
     * Yeni menü ekler ya da var olanı günceller (menuler + menu_yemekleri).
     * Para hareketi olmadığı için yordam yok; iki tablo tek transaction içinde yazılır.
     * Düzenlemede yemekhane, tarih ve öğün değişmez (rezervasyonlar bu menüye bağlıdır);
     * yalnızca fiyatlar ve yemekler güncellenir.
     *
     * @return array{id:int, yemekhane_id:int, tarih:string, ogun_id:int} kaydedilen menünün anahtarı
     */
    public function menuKaydet(?int $menuId, array $veri): array
    {
        $this->dogrula($veri, $menuId === null);
        $db = $this->yazma();
        try {
            $db->beginTransaction();
            if ($menuId === null) {
                $db->prepare(
                    'INSERT INTO menuler (yemekhane_id, tarih, ogun_id, ogrenci_fiyati, personel_fiyati) VALUES (?, ?, ?, ?, ?)'
                )->execute([$veri['yemekhane_id'], $veri['tarih'], $veri['ogun_id'], $veri['ogrenci_fiyati'], $veri['personel_fiyati']]);
                $menuId = (int)$db->lastInsertId();
            } else {
                $st = $db->prepare('UPDATE menuler SET ogrenci_fiyati = ?, personel_fiyati = ? WHERE id = ?');
                $st->execute([$veri['ogrenci_fiyati'], $veri['personel_fiyati'], $menuId]);
                $db->prepare('DELETE FROM menu_yemekleri WHERE menu_id = ?')->execute([$menuId]);
            }
            $ekle = $db->prepare('INSERT INTO menu_yemekleri (menu_id, yemek_id) VALUES (?, ?)');
            foreach ($veri['yemek_idler'] as $yemekId) {
                $ekle->execute([$menuId, $yemekId]);
            }
            $anahtar = $db->prepare('SELECT id, yemekhane_id, tarih, ogun_id FROM menuler WHERE id = ?');
            $anahtar->execute([$menuId]);
            $kayit = $anahtar->fetch();
            $db->commit();
        } catch (PDOException $h) {
            $db->rollBack();
            if ((int)($h->errorInfo[1] ?? 0) === 1062) { // UNIQUE (yemekhane_id, tarih, ogun_id)
                throw new IsHatasi('Bu yemekhane için o gün ve öğünde zaten bir menü var.');
            }
            $this->hataCevir($h);
        } catch (Throwable $h) {
            $db->rollBack();
            throw $h;
        }
        Oturum::yazmaYapildi();
        // Menü değişti: Redis'teki eski kopya silinir, bir sonraki istek yeni menüyü veritabanından okur
        MenuOnbellek::sil(MenuOnbellek::anahtar((int)$kayit['yemekhane_id'], $kayit['tarih'], (int)$kayit['ogun_id']));
        return ['id' => (int)$kayit['id'], 'yemekhane_id' => (int)$kayit['yemekhane_id'],
                'tarih' => $kayit['tarih'], 'ogun_id' => (int)$kayit['ogun_id']];
    }

    private function dogrula(array $v, bool $yeni): void
    {
        $tarih = \DateTime::createFromFormat('!Y-m-d', (string)$v['tarih']);
        if ($yeni && (!$tarih || $tarih->format('Y-m-d') !== $v['tarih'])) {
            throw new IsHatasi('Geçerli bir tarih seçin.');
        }
        if ($v['ogrenci_fiyati'] === null || $v['personel_fiyati'] === null
            || $v['ogrenci_fiyati'] < 0 || $v['personel_fiyati'] < 0) {
            throw new IsHatasi('Fiyatlar 0 ya da daha büyük bir sayı olmalıdır.');
        }
        if ($v['yemek_idler'] === []) {
            throw new IsHatasi('Menüye en az bir yemek ekleyin.');
        }
    }
}
