<?php
/**
 * Şablonlarda (View) kullanılan küçük biçimlendirme yardımcıları.
 * İş kuralı içermez; yalnızca değeri ekranda nasıl gösterileceğine karar verir.
 */
declare(strict_types=1);

/** HTML'e yazılan her değer bundan geçer: özel karakterler kaçırılır (XSS'e karşı). */
function e(mixed $deger): string
{
    return htmlspecialchars((string)$deger, ENT_QUOTES, 'UTF-8');
}

/** 1234.5 -> "1.234,50 TL" */
function tl(mixed $tutar): string
{
    return number_format((float)$tutar, 2, ',', '.') . ' TL';
}

/** "2026-11-18" -> "18 Kas 2026 Çar" */
function tarihTr(string $tarih, bool $gunAdi = true): string
{
    $aylar = ['', 'Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];
    $gunler = ['Paz', 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt'];
    $z = strtotime($tarih);
    $metin = date('j', $z) . ' ' . $aylar[(int)date('n', $z)] . ' ' . date('Y', $z);
    return $gunAdi ? $metin . ' ' . $gunler[(int)date('w', $z)] : $metin;
}

/** "2026-11-18 10:00:00" -> "18 Kas 10:00" */
function zamanTr(?string $zaman): string
{
    if ($zaman === null || $zaman === '') {
        return '—';
    }
    $aylar = ['', 'Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];
    $z = strtotime($zaman);
    return date('j', $z) . ' ' . $aylar[(int)date('n', $z)] . ' ' . date('H:i', $z);
}
