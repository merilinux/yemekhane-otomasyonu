<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Günün menüsü için Redis önbelleği.
 * Anahtar: menu:{yemekhane_id}:{tarih}:{ogun_id}
 * Süre: menünün gününün sonuna kadar (geçmiş bir günse bugünün sonuna kadar).
 * Yönetici menüyü değiştirdiğinde ilgili anahtar silinir.
 * Her istekte verinin nereden geldiği uygulama günlüğüne yazılır (docker compose logs uygulama).
 */
final class MenuOnbellek
{
    /**
     * Önbellekteki menü yapısının sürümü. Aşama 4'te yapıya yarım porsiyon fiyatı eklendi (sürüm 2).
     * Sürümü tutmayan (eski yapıdaki) kayıt bulunursa silinir ve yeniden üretilir.
     */
    public const SURUM = 2;

    public static function anahtar(int $yemekhaneId, string $tarih, int $ogunId): string
    {
        return "menu:{$yemekhaneId}:{$tarih}:{$ogunId}";
    }

    /** Önbellekte varsa oradan, yoksa $uret ile veritabanından alır ve önbelleğe yazar. */
    public static function getir(string $anahtar, string $tarih, callable $uret): ?array
    {
        $redis = RedisBaglanti::al();
        $json = $redis->get($anahtar);
        if ($json !== false) {
            $menu = json_decode($json, true);
            if (($menu['surum'] ?? 1) === self::SURUM) {
                error_log("[onbellek] REDIS        {$anahtar}");
                return $menu;
            }
            $redis->del($anahtar);
            error_log("[onbellek] ESKI_YAPI    {$anahtar} silindi");
        }

        error_log("[onbellek] VERITABANI   {$anahtar}");
        $menu = $uret();
        if ($menu !== null) {
            $bitis = max(strtotime($tarih . ' 23:59:59'), strtotime('today 23:59:59'));
            $redis->setex($anahtar, max(60, $bitis - time()), json_encode($menu, JSON_UNESCAPED_UNICODE));
        }
        return $menu;
    }

    public static function sil(string $anahtar): void
    {
        RedisBaglanti::al()->del($anahtar);
        error_log("[onbellek] SILINDI      {$anahtar}");
    }
}
