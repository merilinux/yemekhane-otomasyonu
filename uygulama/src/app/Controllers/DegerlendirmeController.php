<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Gorunum;
use App\Core\IsHatasi;
use App\Repositories\DegerlendirmeRepository;

final class DegerlendirmeController extends Controller
{
    /** Ekran 6: Kullanılmış menüler ve değerlendirmeler */
    public function liste(): void
    {
        Gorunum::goster('degerlendirme/liste', [
            'menuler' => (new DegerlendirmeRepository())->kullanilmisMenuler($this->kullanici()['id']),
        ]);
    }

    public function form(): void
    {
        $menu = (new DegerlendirmeRepository())->menuBilgisi($this->getInt('menu'));
        if ($menu === null) {
            Gorunum::hata(404, 'Menü bulunamadı.');
            return;
        }
        Gorunum::goster('degerlendirme/form', ['menu' => $menu]);
    }

    public function kaydet(): void
    {
        $menuId = $this->postInt('menu_id');
        $yorum = $this->postMetin('yorum');
        try {
            (new DegerlendirmeRepository())->kaydet(
                $this->kullanici()['id'], $menuId, $this->postInt('puan'),
                $yorum === '' ? null : mb_substr($yorum, 0, 500)
            );
        } catch (IsHatasi $h) {
            Gorunum::yonlendir('/degerlendirme', $h->getMessage(), 'hata');
        }
        Gorunum::yonlendir('/degerlendirme', 'Değerlendirmeniz kaydedildi. Teşekkürler!');
    }
}
