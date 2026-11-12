<?php
declare(strict_types=1);

namespace App\Repositories;

final class BakiyeRepository extends Depo
{
    public function guncelBakiye(int $kullaniciId): string
    {
        return (string)($this->satir('SELECT bakiye FROM kullanicilar WHERE id = ?', [$kullaniciId])['bakiye'] ?? '0');
    }

    public function hareketler(int $kullaniciId): array
    {
        return $this->satirlar(
            'SELECT tur, tutar, aciklama, rezervasyon_id, olusturma
               FROM bakiye_hareketleri
              WHERE kullanici_id = ?
              ORDER BY olusturma DESC, id DESC',
            [$kullaniciId]
        );
    }

    /** Tutar sınırı (10–1000 TL) yordamın içinde kontrol edilir. */
    public function yukle(int $kullaniciId, string $tutar): array
    {
        return $this->yordamCagir('sp_bakiye_yukle', [$kullaniciId, $tutar]);
    }
}
