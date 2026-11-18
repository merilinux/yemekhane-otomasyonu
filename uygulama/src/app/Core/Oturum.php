<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Oturum yönetimi (Aşama 3: Redis).
 * Tarayıcıda yalnızca rastgele bir jeton (çerez "oturum") durur; oturum verisi Redis'te
 * "oturum:{jeton}" anahtarında JSON olarak saklanır. Süre 30 dakikadır ve her istekte
 * yenilenir. Veri uygulama container'ında değil Redis'te olduğu için container yeniden
 * başlasa da kullanıcının oturumu düşmez.
 */
final class Oturum
{
    private const SURE_SN = 1800;          // 30 dakika
    private const YAZMA_SONRASI_SN = 5;    // yazmadan sonra okumaların kaynaktan yapılacağı süre
    private const CEREZ = 'oturum';

    private static ?string $jeton = null;
    private static array $veri = [];
    private static bool $degisti = false;

    public static function baslat(): void
    {
        $jeton = $_COOKIE[self::CEREZ] ?? '';
        if (preg_match('/^[a-f0-9]{64}$/', $jeton)) {
            $json = RedisBaglanti::al()->get(self::anahtar($jeton));
            if ($json !== false) {
                self::$jeton = $jeton;
                self::$veri = json_decode($json, true) ?: [];
                RedisBaglanti::al()->expire(self::anahtar($jeton), self::SURE_SN); // her istekte 30 dk yenile
            }
        }
        // İstek sonunda değişen veriyi Redis'e yaz
        register_shutdown_function([self::class, 'kaydet']);
    }

    public static function kaydet(): void
    {
        if (!self::$degisti) {
            return;
        }
        RedisBaglanti::al()->setex(self::anahtar(self::$jeton), self::SURE_SN, json_encode(self::$veri, JSON_UNESCAPED_UNICODE));
    }

    /** @return array{id:int, ad:string, soyad:string, rol:string}|null */
    public static function kullanici(): ?array
    {
        return self::$veri['kullanici'] ?? null;
    }

    public static function girisYap(array $kullanici): void
    {
        // Girişte yeni jeton üretilir (oturum sabitleme / session fixation saldırısına karşı)
        if (self::$jeton !== null) {
            RedisBaglanti::al()->del(self::anahtar(self::$jeton));
        }
        self::yeniJeton();
        self::$veri = [
            'kullanici' => [
                'id'    => (int)$kullanici['id'],
                'ad'    => $kullanici['ad'],
                'soyad' => $kullanici['soyad'],
                'rol'   => $kullanici['rol'],
            ],
            'csrf' => bin2hex(random_bytes(32)),
        ];
        self::$degisti = true;
    }

    public static function cikisYap(): void
    {
        if (self::$jeton !== null) {
            RedisBaglanti::al()->del(self::anahtar(self::$jeton)); // çıkışta Redis kaydı silinir
        }
        setcookie(self::CEREZ, '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        self::$jeton = null;
        self::$veri = [];
        self::$degisti = false;
    }

    public static function csrfJeton(): string
    {
        if (!isset(self::$veri['csrf'])) {
            self::$veri['csrf'] = bin2hex(random_bytes(32));
            self::degistiIsaretle();
        }
        return self::$veri['csrf'];
    }

    public static function csrfGecerliMi(?string $gelen): bool
    {
        return is_string($gelen) && isset(self::$veri['csrf']) && hash_equals(self::$veri['csrf'], $gelen);
    }

    /** Bir sonraki sayfada bir kez gösterilecek mesaj (Post/Redirect/Get). */
    public static function bildirim(string $mesaj, string $tur = 'basari'): void
    {
        self::$veri['bildirim'] = ['mesaj' => $mesaj, 'tur' => $tur];
        self::degistiIsaretle();
    }

    public static function bildirimAl(): ?array
    {
        $b = self::$veri['bildirim'] ?? null;
        if ($b !== null) {
            unset(self::$veri['bildirim']);
            self::$degisti = true;
        }
        return $b;
    }

    /** Yazma işlemi yapıldığını not eder; kısa süre okumalar kaynaktan yapılır. */
    public static function yazmaYapildi(): void
    {
        self::$veri['son_yazma'] = time();
        self::degistiIsaretle();
    }

    public static function yakinZamandaYazdiMi(): bool
    {
        return isset(self::$veri['son_yazma']) && time() - self::$veri['son_yazma'] < self::YAZMA_SONRASI_SN;
    }

    /**
     * Veri değişti; istek sonunda Redis'e yazılacak. Henüz jeton yoksa çerez şimdi,
     * sayfa çıktısı başlamadan gönderilir (çerez bir HTTP başlığıdır).
     */
    private static function degistiIsaretle(): void
    {
        if (self::$jeton === null) {
            self::yeniJeton();
        }
        self::$degisti = true;
    }

    private static function yeniJeton(): void
    {
        self::$jeton = bin2hex(random_bytes(32));
        setcookie(self::CEREZ, self::$jeton, ['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    }

    private static function anahtar(string $jeton): string
    {
        return 'oturum:' . $jeton;
    }
}
