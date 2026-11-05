<?php
declare(strict_types=1);

namespace App\Core;

/**
 * İsteğin yöntemine (GET/POST) ve yoluna bakıp ilgili Controller metodunu çağırır.
 * Yetki ve CSRF kontrolü burada tek bir yerde yapılır; Controller'lar bunu tekrar etmez.
 */
final class Router
{
    /** @var array<string, array<string, array{0: array{0: class-string, 1: string}, 1: string}>> */
    private array $yollar = [];

    public function ekle(string $yontem, string $yol, array $hedef, string $erisim): void
    {
        $this->yollar[$yol][$yontem] = [$hedef, $erisim];
    }

    public function calistir(string $yontem, string $yol): void
    {
        $yol = rtrim($yol, '/') ?: '/';

        if (!isset($this->yollar[$yol])) {
            Gorunum::hata(404, 'Sayfa bulunamadı.');
            return;
        }
        if (!isset($this->yollar[$yol][$yontem])) {
            // Yol var ama yöntem yanlış: 405 ve izin verilen yöntemler
            header('Allow: ' . implode(', ', array_keys($this->yollar[$yol])));
            Gorunum::hata(405, 'Bu adres ' . $yontem . ' yöntemini kabul etmez.');
            return;
        }

        [[$sinif, $metot], $erisim] = $this->yollar[$yol][$yontem];

        $kullanici = Oturum::kullanici();
        if ($erisim !== 'herkes' && $kullanici === null) {
            Gorunum::yonlendir('/giris', 'Devam etmek için giriş yapın.', 'hata');
        }
        if ($erisim === 'yonetici' && $kullanici['rol'] !== 'yonetici') {
            Gorunum::hata(403, 'Bu sayfa yalnızca yöneticilere açıktır.');
            return;
        }
        // Veriyi değiştiren her istek, formdaki gizli CSRF jetonunu taşımalıdır
        if ($yontem === 'POST' && !Oturum::csrfGecerliMi($_POST['csrf'] ?? null)) {
            Gorunum::hata(403, 'Form süresi doldu ya da geçersiz. Sayfayı yenileyip tekrar deneyin.');
            return;
        }

        (new $sinif())->$metot();
    }
}
