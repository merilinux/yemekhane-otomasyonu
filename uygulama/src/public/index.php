<?php
/**
 * Ön denetleyici (front controller).
 * Apache, statik dosyalar (/css, /img, /js, /hata) dışındaki her isteği
 * uygulama container'ına iletir; uygulama içinde de her istek bu dosyaya gelir.
 * Akış: istek -> Router -> Controller -> Repository (veri katmanı) -> View -> yanıt
 */
declare(strict_types=1);

// Sınıfları klasör yapısına göre otomatik yükle: App\Controllers\MenuController -> app/Controllers/MenuController.php
spl_autoload_register(function (string $sinif): void {
    $onek = 'App\\';
    if (strncmp($sinif, $onek, strlen($onek)) !== 0) {
        return;
    }
    $dosya = __DIR__ . '/../app/' . str_replace('\\', '/', substr($sinif, strlen($onek))) . '.php';
    if (is_file($dosya)) {
        require $dosya;
    }
});

require __DIR__ . '/../app/yardimcilar.php';

use App\Core\Oturum;
use App\Core\Router;
use App\Controllers\GirisController;
use App\Controllers\MenuController;
use App\Controllers\RezervasyonController;
use App\Controllers\BakiyeController;
use App\Controllers\DegerlendirmeController;
use App\Controllers\YonetimController;
use App\Controllers\ProfilController;

Oturum::baslat();

$router = new Router();

// Yöntem, yol, [Controller, metot], erişim ('herkes' | 'uye' | 'yonetici')
$router->ekle('GET',  '/',                       [MenuController::class, 'anaSayfa'],        'herkes');
$router->ekle('GET',  '/giris',                  [GirisController::class, 'form'],           'herkes');
$router->ekle('POST', '/giris',                  [GirisController::class, 'girisYap'],       'herkes');
$router->ekle('POST', '/cikis',                  [GirisController::class, 'cikisYap'],       'uye');

$router->ekle('GET',  '/menu',                   [MenuController::class, 'gunluk'],          'uye');
$router->ekle('GET',  '/haftalik',               [MenuController::class, 'haftalik'],        'uye');

$router->ekle('POST', '/rezervasyon',            [RezervasyonController::class, 'yap'],      'uye');
$router->ekle('GET',  '/rezervasyonlarim',       [RezervasyonController::class, 'liste'],    'uye');
$router->ekle('POST', '/rezervasyon/iptal',      [RezervasyonController::class, 'iptal'],    'uye');

$router->ekle('GET',  '/bakiye',                 [BakiyeController::class, 'goster'],        'uye');
$router->ekle('POST', '/bakiye/yukle',           [BakiyeController::class, 'yukle'],         'uye');

$router->ekle('GET',  '/degerlendirme',          [DegerlendirmeController::class, 'liste'],  'uye');
$router->ekle('GET',  '/degerlendirme/form',     [DegerlendirmeController::class, 'form'],   'uye');
$router->ekle('POST', '/degerlendirme',          [DegerlendirmeController::class, 'kaydet'], 'uye');

$router->ekle('GET',  '/profil',                 [ProfilController::class, 'goster'],        'uye');
$router->ekle('POST', '/profil',                 [ProfilController::class, 'kaydet'],        'uye');

$router->ekle('GET',  '/yonetim',                [YonetimController::class, 'panel'],        'yonetici');
$router->ekle('GET',  '/yonetim/menu',           [YonetimController::class, 'menuForm'],     'yonetici');
$router->ekle('POST', '/yonetim/menu',           [YonetimController::class, 'menuKaydet'],   'yonetici');

$router->calistir($_SERVER['REQUEST_METHOD'] ?? 'GET', parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
