<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * İki ayrı veritabanı bağlantısı:
 *   yazma() -> mysql-primary (kaynak): INSERT/UPDATE ve stored procedure çağrıları
 *   okuma() -> mysql-replica (replika): listeleme ve raporlar
 * Bağlantı bilgileri docker-compose.yml'deki ortam değişkenlerinden gelir.
 */
final class Veritabani
{
    private static ?PDO $yazma = null;
    private static ?PDO $okuma = null;

    public static function yazma(): PDO
    {
        return self::$yazma ??= self::baglan((string)getenv('DB_YAZMA_HOST'));
    }

    /**
     * Replikasyon eşzamansızdır: kaynağa yazılan veri replikaya birkaç milisaniye
     * (yük altında daha fazla) sonra ulaşır. Kullanıcı az önce bir yazma yaptıysa
     * kendi değişikliğini görebilsin diye kısa süre okumalar da kaynaktan yapılır.
     */
    public static function okuma(): PDO
    {
        if (Oturum::yakinZamandaYazdiMi()) {
            return self::yazma();
        }
        return self::$okuma ??= self::baglan((string)getenv('DB_OKUMA_HOST'));
    }

    private static function baglan(string $host): PDO
    {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $host, getenv('DB_PORT') ?: '3306', getenv('DB_ADI'));
        return new PDO($dsn, (string)getenv('DB_KULLANICI'), (string)getenv('DB_SIFRE'), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
}
