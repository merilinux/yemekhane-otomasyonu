<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\IsHatasi;
use App\Core\Oturum;
use PDOException;

final class DegerlendirmeRepository extends Depo
{
    /** Kullanıcının kullandığı (turnikeden geçtiği) menüler ve varsa verdiği puan. */
    public function kullanilmisMenuler(int $kullaniciId): array
    {
        return $this->satirlar(
            'SELECT m.id AS menu_id, m.tarih, o.ad AS ogun, y.ad AS yemekhane, d.puan, d.yorum
               FROM rezervasyonlar r
               JOIN menuler m      ON m.id = r.menu_id
               JOIN ogunler o      ON o.id = m.ogun_id
               JOIN yemekhaneler y ON y.id = m.yemekhane_id
               LEFT JOIN degerlendirmeler d ON d.menu_id = r.menu_id AND d.kullanici_id = r.kullanici_id
              WHERE r.kullanici_id = ? AND r.durum = "kullanildi"
              ORDER BY m.tarih DESC, o.sira DESC',
            [$kullaniciId]
        );
    }

    /**
     * İş kuralı (şemada değil, uygulamada): yalnızca kullanılmış menü değerlendirilir.
     * Kontrol, yazmanın yapılacağı kaynakta yapılır ki replikasyon gecikmesi etkilemesin.
     */
    public function kaydet(int $kullaniciId, int $menuId, int $puan, ?string $yorum): void
    {
        if ($puan < 1 || $puan > 5) {
            throw new IsHatasi('Puan 1 ile 5 arasında olmalıdır.');
        }
        $st = $this->yazma()->prepare(
            'SELECT 1 FROM rezervasyonlar WHERE kullanici_id = ? AND menu_id = ? AND durum = "kullanildi"'
        );
        $st->execute([$kullaniciId, $menuId]);
        if ($st->fetchColumn() === false) {
            throw new IsHatasi('Yalnızca kullandığınız menüleri değerlendirebilirsiniz.');
        }

        try {
            $this->yazma()
                ->prepare('INSERT INTO degerlendirmeler (kullanici_id, menu_id, puan, yorum) VALUES (?, ?, ?, ?)')
                ->execute([$kullaniciId, $menuId, $puan, $yorum]);
        } catch (PDOException $h) {
            if ((int)($h->errorInfo[1] ?? 0) === 1062) { // UNIQUE (kullanici_id, menu_id)
                throw new IsHatasi('Bu menüyü zaten değerlendirdiniz.');
            }
            $this->hataCevir($h);
        }
        Oturum::yazmaYapildi();
    }

    public function menuBilgisi(int $menuId): ?array
    {
        return $this->satir(
            'SELECT m.id AS menu_id, m.tarih, o.ad AS ogun, y.ad AS yemekhane
               FROM menuler m JOIN ogunler o ON o.id = m.ogun_id JOIN yemekhaneler y ON y.id = m.yemekhane_id
              WHERE m.id = ?',
            [$menuId]
        );
    }
}
