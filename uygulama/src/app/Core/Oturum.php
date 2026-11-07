<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Oturum yönetimi. Uygulamanın geri kalanı yalnızca bu sınıfın metotlarını kullanır;
 * verinin nerede saklandığını (dosya ya da Redis) bilmez.
 * Aşama 2: PHP'nin yerleşik dosya tabanlı oturumu kullanılır.
 */
final class Oturum
{
    /** Yazmadan sonra bu kadar saniye okumalar da kaynaktan yapılır (replikasyon gecikmesi). */
    private const YAZMA_SONRASI_SN = 5;

    public static function baslat(): void
    {
        session_name('oturum');
        session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }

    /** @return array{id:int, ad:string, soyad:string, rol:string}|null */
    public static function kullanici(): ?array
    {
        return $_SESSION['kullanici'] ?? null;
    }

    public static function girisYap(array $kullanici): void
    {
        session_regenerate_id(true); // oturum sabitleme (session fixation) saldırısına karşı
        $_SESSION['kullanici'] = [
            'id'    => (int)$kullanici['id'],
            'ad'    => $kullanici['ad'],
            'soyad' => $kullanici['soyad'],
            'rol'   => $kullanici['rol'],
        ];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    public static function cikisYap(): void
    {
        $_SESSION = [];
        session_destroy();
        setcookie('oturum', '', ['expires' => time() - 3600, 'path' => '/']);
    }

    public static function csrfJeton(): string
    {
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
        return $_SESSION['csrf'];
    }

    public static function csrfGecerliMi(?string $gelen): bool
    {
        return is_string($gelen) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $gelen);
    }

    /** Bir sonraki sayfada bir kez gösterilecek mesaj (Post/Redirect/Get). */
    public static function bildirim(string $mesaj, string $tur = 'basari'): void
    {
        $_SESSION['bildirim'] = ['mesaj' => $mesaj, 'tur' => $tur];
    }

    public static function bildirimAl(): ?array
    {
        $b = $_SESSION['bildirim'] ?? null;
        unset($_SESSION['bildirim']);
        return $b;
    }

    /** Yazma işlemi yapıldığını not eder; kısa süre okumalar kaynaktan yapılır. */
    public static function yazmaYapildi(): void
    {
        $_SESSION['son_yazma'] = time();
    }

    public static function yakinZamandaYazdiMi(): bool
    {
        return isset($_SESSION['son_yazma']) && time() - $_SESSION['son_yazma'] < self::YAZMA_SONRASI_SN;
    }
}
