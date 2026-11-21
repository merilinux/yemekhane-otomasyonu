<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Gorunum;
use App\Core\Oturum;
use App\Repositories\KullaniciRepository;
use App\Repositories\MenuRepository;

final class MenuController extends Controller
{
    public function anaSayfa(): void
    {
        Gorunum::yonlendir(Oturum::kullanici() ? '/menu' : '/giris');
    }

    /** Ekran 2: Günün menüsü (yemekhane, öğün ve tarih seçilebilir). */
    public function gunluk(): void
    {
        $depo = new MenuRepository();
        $yemekhaneId = $this->getInt('yemekhane', 1);
        $ogunId      = $this->getInt('ogun', 2);
        $tarih       = $this->getTarih('tarih');

        Gorunum::goster('menu/gunluk', [
            'yemekhaneler' => $depo->yemekhaneler(),
            'ogunler'      => $depo->ogunler(),
            'secim'        => ['yemekhane' => $yemekhaneId, 'ogun' => $ogunId, 'tarih' => $tarih],
            'menu'         => $depo->alerjenUyarisiEkle(
                $depo->menuDetay($yemekhaneId, $tarih, $ogunId),
                (new KullaniciRepository())->alerjenIdleri($this->kullanici()['id'])
            ),
        ]);
    }

    /** Ekran 3: Haftalık menü ve rezervasyon. */
    public function haftalik(): void
    {
        $depo = new MenuRepository();
        $k = $this->kullanici();
        $yemekhaneId = $this->getInt('yemekhane', 1);

        Gorunum::goster('menu/haftalik', [
            'yemekhaneler' => $depo->yemekhaneler(),
            'yemekhaneId'  => $yemekhaneId,
            'gunler'       => $depo->haftalik($yemekhaneId, $k['id'], $k['rol']),
        ]);
    }
}
