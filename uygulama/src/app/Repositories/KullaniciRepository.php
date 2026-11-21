<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Oturum;
use Throwable;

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

    /** Tüm alerjenler (profil formu için). */
    public function alerjenler(): array
    {
        return $this->satirlar('SELECT id, ad FROM alerjenler ORDER BY ad');
    }

    /** @return int[] kullanıcının seçtiği alerjenlerin id'leri */
    public function alerjenIdleri(int $kullaniciId): array
    {
        $st = $this->okuma()->prepare('SELECT alerjen_id FROM kullanici_alerjenleri WHERE kullanici_id = ?');
        $st->execute([$kullaniciId]);
        return array_map('intval', $st->fetchAll(\PDO::FETCH_COLUMN));
    }

    /** Seçimi tümüyle değiştirir: eskiler silinir, yeniler eklenir (tek transaction, kaynakta). */
    public function alerjenleriKaydet(int $kullaniciId, array $alerjenIdleri): void
    {
        $db = $this->yazma();
        try {
            $db->beginTransaction();
            $db->prepare('DELETE FROM kullanici_alerjenleri WHERE kullanici_id = ?')->execute([$kullaniciId]);
            $ekle = $db->prepare('INSERT INTO kullanici_alerjenleri (kullanici_id, alerjen_id) VALUES (?, ?)');
            foreach ($alerjenIdleri as $id) {
                $ekle->execute([$kullaniciId, $id]);
            }
            $db->commit();
        } catch (Throwable $h) {
            $db->rollBack();
            throw $h;
        }
        Oturum::yazmaYapildi();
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
