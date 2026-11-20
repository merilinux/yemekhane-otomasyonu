<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Gorunum;
use App\Core\IsHatasi;
use App\Repositories\RezervasyonRepository;

final class RezervasyonController extends Controller
{
    public function yap(): void
    {
        $geri = '/haftalik?yemekhane=' . $this->postInt('yemekhane');
        try {
            $sonuc = (new RezervasyonRepository())->yap(
                $this->kullanici()['id'], $this->postInt('menu_id'), $this->postMetin('porsiyon') ?: 'tam'
            );
        } catch (IsHatasi $h) {
            Gorunum::yonlendir($geri, $h->getMessage(), 'hata');   // yordamın mesajı olduğu gibi
        }
        // Bakiye, yordamın KAYNAKTA hesaplayıp döndürdüğü değerdir (replikadan okunmaz)
        Gorunum::yonlendir($geri, sprintf('Rezervasyon yapıldı. Ücret: %s · Güncel bakiye: %s',
            tl($sonuc['ucret']), tl($sonuc['bakiye'])));
    }

    /** Ekran 4: Rezervasyonlarım */
    public function liste(): void
    {
        Gorunum::goster('rezervasyon/liste', [
            'rezervasyonlar' => (new RezervasyonRepository())->kullanicininRezervasyonlari($this->kullanici()['id']),
        ]);
    }

    public function iptal(): void
    {
        try {
            $sonuc = (new RezervasyonRepository())->iptal($this->kullanici()['id'], $this->postInt('rezervasyon_id'));
        } catch (IsHatasi $h) {
            Gorunum::yonlendir('/rezervasyonlarim', $h->getMessage(), 'hata');
        }
        Gorunum::yonlendir('/rezervasyonlarim', sprintf('Rezervasyon iptal edildi. İade: %s · Güncel bakiye: %s',
            tl($sonuc['iade']), tl($sonuc['bakiye'])));
    }
}
