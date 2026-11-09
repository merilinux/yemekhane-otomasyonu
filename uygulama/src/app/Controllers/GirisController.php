<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Gorunum;
use App\Core\Oturum;
use App\Repositories\KullaniciRepository;

final class GirisController extends Controller
{
    public function form(): void
    {
        if (Oturum::kullanici() !== null) {
            Gorunum::yonlendir('/menu');
        }
        Gorunum::goster('giris/form', ['eposta' => '']);
    }

    public function girisYap(): void
    {
        $eposta = $this->postMetin('eposta');
        $kullanici = (new KullaniciRepository())->dogrula($eposta, (string)($_POST['sifre'] ?? ''));

        if ($kullanici === null) {
            // Hangi bilginin yanlış olduğu söylenmez (hesap varlığı sızdırılmaz)
            Gorunum::goster('giris/form', [
                'eposta'   => $eposta,
                'bildirim' => ['tur' => 'hata', 'mesaj' => 'E-posta ya da şifre hatalı.'],
            ], 401);
            return;
        }

        Oturum::girisYap($kullanici);
        Gorunum::yonlendir('/menu', 'Hoş geldiniz, ' . $kullanici['ad'] . '.');
    }

    public function cikisYap(): void
    {
        Oturum::cikisYap();
        Gorunum::yonlendir('/giris');
    }
}
