<?php
declare(strict_types=1);

namespace App\Core;

/**
 * View katmanı yardımcıları: şablonu ortak sayfa iskeleti (layout) içinde çizer,
 * yönlendirme ve hata sayfası üretir.
 */
final class Gorunum
{
    /** Views klasöründeki bir şablonu, verilen değişkenlerle layout içinde gösterir. */
    public static function goster(string $sablon, array $veri = [], int $durumKodu = 200): void
    {
        http_response_code($durumKodu);
        $veri['kullanici'] = Oturum::kullanici();
        $veri['bildirim']  = $veri['bildirim'] ?? Oturum::bildirimAl();
        $veri['csrf']      = Oturum::csrfJeton();

        extract($veri, EXTR_SKIP);
        ob_start();
        require __DIR__ . '/../Views/' . $sablon . '.php';
        $icerik = ob_get_clean();
        require __DIR__ . '/../Views/layout.php';
    }

    /** POST işleminden sonra mesajla birlikte başka sayfaya yönlendirir (Post/Redirect/Get). */
    public static function yonlendir(string $adres, ?string $mesaj = null, string $tur = 'basari'): never
    {
        if ($mesaj !== null) {
            Oturum::bildirim($mesaj, $tur);
        }
        header('Location: ' . $adres, true, 303);
        exit;
    }

    public static function hata(int $kod, string $mesaj): void
    {
        self::goster('hata/hata', ['baslik' => (string)$kod, 'mesaj' => $mesaj], $kod);
    }
}
