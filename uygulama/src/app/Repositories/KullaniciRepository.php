<?php
declare(strict_types=1);

namespace App\Repositories;

final class KullaniciRepository extends Depo
{
    /** Giriş için kullanıcıyı e-postasıyla bulur (replikadan okunur). */
    public function epostaIleBul(string $eposta): ?array
    {
        return $this->satir(
            'SELECT id, ad, soyad, eposta, sifre_hash, rol, aktif FROM kullanicilar WHERE eposta = ?',
            [$eposta]
        );
    }

    /**
     * Kimlik doğrulama: bcrypt özetini password_verify ile karşılaştırır.
     * Kullanıcı yoksa da aynı sürede yanıt vermek için sahte bir özetle doğrulama yapılır.
     */
    public function dogrula(string $eposta, string $sifre): ?array
    {
        $k = $this->epostaIleBul($eposta);
        $ozet = $k['sifre_hash'] ?? '$2y$10$abcdefghijklmnopqrstuuHk9.UW8tW0tAa2n2v7SkXBl4OJcG0Iqa';
        if (!password_verify($sifre, $ozet) || $k === null || (int)$k['aktif'] !== 1) {
            return null;
        }
        return $k;
    }
}
