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
            error_log("[onbellek] REDIS        {$anahtar}");
            return json_decode($json, true);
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
