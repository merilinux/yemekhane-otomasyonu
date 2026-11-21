<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Gorunum;
use App\Repositories\KullaniciRepository;

/** Aşama 4: Profil sayfasında kullanıcının alerjen seçimi */
final class ProfilController extends Controller
{
    public function goster(): void
    {
        $depo = new KullaniciRepository();
        Gorunum::goster('profil/goster', [
            'alerjenler' => $depo->alerjenler(),
            'seciliIdler' => $depo->alerjenIdleri($this->kullanici()['id']),
        ]);
    }

    public function kaydet(): void
    {
        $depo = new KullaniciRepository();
        $gecerli = array_column($depo->alerjenler(), 'id');
        $secim = array_values(array_intersect(
            array_map('intval', (array)($_POST['alerjenler'] ?? [])),
            array_map('intval', $gecerli)
        ));
        $depo->alerjenleriKaydet($this->kullanici()['id'], $secim);
        Gorunum::yonlendir('/profil', 'Alerjen tercihleriniz kaydedildi. Menüde bu alerjenleri içeren yemekler uyarıyla gösterilecek.');
    }
}
