<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\IsHatasi;
use App\Core\Oturum;
use App\Core\Veritabani;
use PDO;
use PDOException;

/**
 * Tüm Repository sınıflarının ortak tabanı (veri katmanı).
 * SQL yalnızca Repository sınıflarında bulunur; Controller'lar SQL görmez.
 */
abstract class Depo
{
    protected function okuma(): PDO
    {
        return Veritabani::okuma();
    }

    protected function yazma(): PDO
    {
        return Veritabani::yazma();
    }

    /** Replikadan (okuma) birden çok satır getirir. */
    protected function satirlar(string $sql, array $parametreler = []): array
    {
        $st = $this->okuma()->prepare($sql);
        $st->execute($parametreler);
        return $st->fetchAll();
    }

    protected function satir(string $sql, array $parametreler = []): ?array
    {
        $st = $this->okuma()->prepare($sql);
        $st->execute($parametreler);
        return $st->fetch() ?: null;
    }

    /**
     * Stored procedure'ü KAYNAKTA çağırır ve döndürdüğü tek satırı verir.
     * Yordam kendi transaction'ını yönettiği için burada BEGIN/COMMIT yoktur.
     * SQLSTATE 45000 (MySQL 1644) hatası, yordamın Türkçe mesajıyla IsHatasi'na çevrilir.
     */
    protected function yordamCagir(string $yordam, array $parametreler): array
    {
        $soruIsaretleri = implode(', ', array_fill(0, count($parametreler), '?'));
        try {
            $st = $this->yazma()->prepare("CALL {$yordam}({$soruIsaretleri})");
            $st->execute($parametreler);
            $sonuc = $st->fetch() ?: [];
            $st->closeCursor(); // CALL ek bir sonuç kümesi döndürür; bağlantıyı serbest bırak
        } catch (PDOException $h) {
            $this->hataCevir($h);
        }
        Oturum::yazmaYapildi();
        return $sonuc;
    }

    /** Veritabanı hatasını kullanıcıya gösterilecek mesaja çevirir ya da yeniden fırlatır. */
    protected function hataCevir(PDOException $h): never
    {
        $kod = (int)($h->errorInfo[1] ?? 0);
        if ($kod === 1644) {                 // SIGNAL SQLSTATE '45000': yordamın iş kuralı mesajı
            throw new IsHatasi((string)$h->errorInfo[2]);
        }
        if ($kod === 3819) {                 // CHECK kısıtı ihlali: programlama hatası, kullanıcıya ham gösterilmez
            error_log('CHECK ihlali: ' . $h->getMessage());
            throw new IsHatasi('İşlem tamamlanamadı. Lütfen girdiğiniz değerleri kontrol edin.');
        }
        throw $h;
    }
}
