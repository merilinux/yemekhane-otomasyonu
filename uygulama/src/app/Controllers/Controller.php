<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Oturum;

/**
 * Controller tabanı. Controller'lar istekten girdiyi alır, Repository'yi çağırır
 * ve sonucu View'a verir. SQL ve iş kuralı içermez.
 */
abstract class Controller
{
    protected function kullanici(): array
    {
        return Oturum::kullanici();
    }

    protected function getInt(string $ad, int $varsayilan = 0): int
    {
        $d = filter_input(INPUT_GET, $ad, FILTER_VALIDATE_INT);
        return is_int($d) ? $d : $varsayilan;
    }

    protected function postInt(string $ad): int
    {
        $d = filter_input(INPUT_POST, $ad, FILTER_VALIDATE_INT);
        return is_int($d) ? $d : 0;
    }

    protected function postMetin(string $ad): string
    {
        return trim((string)($_POST[$ad] ?? ''));
    }

    /** "12,50" ya da "12.50" -> 12.5; sayı değilse null */
    protected function postSayi(string $ad): ?float
    {
        $v = str_replace(',', '.', $this->postMetin($ad));
        return is_numeric($v) ? (float)$v : null;
    }

    /** Geçerli YYYY-AA-GG tarihi ya da bugünü döndürür. */
    protected function getTarih(string $ad): string
    {
        $t = (string)($_GET[$ad] ?? '');
        $d = \DateTime::createFromFormat('!Y-m-d', $t);
        return ($d && $d->format('Y-m-d') === $t) ? $t : date('Y-m-d');
    }
}
