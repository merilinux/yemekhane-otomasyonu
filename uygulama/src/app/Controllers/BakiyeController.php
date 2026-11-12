<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Gorunum;
use App\Core\IsHatasi;
use App\Repositories\BakiyeRepository;

final class BakiyeController extends Controller
{
    /** Ekran 5: Bakiye, hareket geçmişi ve yükleme formu */
    public function goster(): void
    {
        $depo = new BakiyeRepository();
        $id = $this->kullanici()['id'];
        Gorunum::goster('bakiye/goster', [
            'bakiye'     => $depo->guncelBakiye($id),
            'hareketler' => $depo->hareketler($id),
        ]);
    }

    public function yukle(): void
    {
        $tutar = str_replace(',', '.', $this->postMetin('tutar'));
        if (!is_numeric($tutar)) {
            Gorunum::yonlendir('/bakiye', 'Geçerli bir tutar girin.', 'hata');
        }
        try {
            $sonuc = (new BakiyeRepository())->yukle($this->kullanici()['id'], $tutar);
        } catch (IsHatasi $h) {
            Gorunum::yonlendir('/bakiye', $h->getMessage(), 'hata');
        }
        Gorunum::yonlendir('/bakiye', 'Bakiye yüklendi. Güncel bakiye: ' . tl($sonuc['bakiye']));
    }
}
