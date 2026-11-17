<?php
declare(strict_types=1);

namespace App\Core;

use Redis;

/** Redis bağlantısı (istek boyunca tek bağlantı). Adres ortam değişkenlerinden gelir. */
final class RedisBaglanti
{
    private static ?Redis $redis = null;

    public static function al(): Redis
    {
        if (self::$redis === null) {
            self::$redis = new Redis();
            self::$redis->connect((string)getenv('REDIS_HOST'), (int)(getenv('REDIS_PORT') ?: 6379), 2.0);
        }
        return self::$redis;
    }
}
