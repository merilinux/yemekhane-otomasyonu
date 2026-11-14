<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Gorunum;
use App\Core\IsHatasi;
use App\Repositories\MenuRepository;
use App\Repositories\YonetimRepository;

final class YonetimController extends Controller
{
    /** Ekran 7: Menü bazında doluluk ve ortalama puan */
    public function panel(): void
    {
        Gorunum::goster('yonetim/panel', [
            'menuler' => (new YonetimRepository())->menuRaporu(
                date('Y-m-d', strtotime('-7 days')), date('Y-m-d', strtotime('+6 days'))
            ),
        ]);
    }

    /** Yeni menü (id yok) ya da düzenleme (?id=...) formu */
    public function menuForm(): void
    {
        $depo = new YonetimRepository();
        $menu = null;
        if ($this->getInt('id') > 0) {
            $menu = $depo->menu($this->getInt('id'));
            if ($menu === null) {
                Gorunum::hata(404, 'Menü bulunamadı.');
                return;
            }
        }
        $menuDepo = new MenuRepository();
        Gorunum::goster('yonetim/menu_form', [
            'menu'         => $menu,
            'yemekler'     => $depo->yemekler(),
            'yemekhaneler' => $menuDepo->yemekhaneler(),
            'ogunler'      => $menuDepo->ogunler(),
        ]);
    }

    public function menuKaydet(): void
    {
        $menuId = $this->postInt('id') ?: null;
        $veri = [
            'yemekhane_id'    => $this->postInt('yemekhane_id'),
            'tarih'           => $this->postMetin('tarih'),
            'ogun_id'         => $this->postInt('ogun_id'),
            'ogrenci_fiyati'  => $this->postSayi('ogrenci_fiyati'),
            'personel_fiyati' => $this->postSayi('personel_fiyati'),
            'yemek_idler'     => array_values(array_unique(array_map('intval', (array)($_POST['yemekler'] ?? [])))),
        ];
        $geri = '/yonetim/menu' . ($menuId ? '?id=' . $menuId : '');
        try {
            (new YonetimRepository())->menuKaydet($menuId, $veri);
        } catch (IsHatasi $h) {
            Gorunum::yonlendir($geri, $h->getMessage(), 'hata');
        }
        Gorunum::yonlendir('/yonetim', $menuId ? 'Menü güncellendi.' : 'Menü oluşturuldu.');
    }
}
