<?php
/** Ortak sayfa iskeleti. $icerik: şablonun ürettiği HTML, $baslik: sayfa başlığı */
$yol = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$menuOgeleri = [
    '/menu'             => 'Günün Menüsü',
    '/haftalik'         => 'Haftalık',
    '/rezervasyonlarim' => 'Rezervasyonlarım',
    '/bakiye'           => 'Bakiye',
    '/degerlendirme'    => 'Değerlendir',
    '/profil'           => 'Profil',
];
$rolAdi = ['ogrenci' => 'Öğrenci', 'personel' => 'Personel', 'yonetici' => 'Yönetici'];
if (($kullanici['rol'] ?? '') === 'yonetici') {
    $menuOgeleri['/yonetim'] = 'Yönetim';
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($baslik ?? 'Yemekhane') ?> · Kampüs Yemekhanesi</title>
  <link rel="stylesheet" href="/css/temel.css">
  <link rel="stylesheet" href="/css/uygulama.css">
</head>
<body>
<header class="ust">
  <div class="kapsayici ust-ic">
    <a class="logo" href="/menu">Kampüs<span>Yemekhanesi</span></a>
    <?php if ($kullanici): ?>
      <form method="post" action="/cikis" class="cikis">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <span class="kim"><?= e($kullanici['ad'] . ' ' . $kullanici['soyad']) ?> · <?= e($rolAdi[$kullanici['rol']]) ?></span>
        <button type="submit" class="dugme-cizgi">Çıkış</button>
      </form>
    <?php endif; ?>
  </div>
  <?php if ($kullanici): ?>
  <nav class="kapsayici gezinme" aria-label="Ana menü">
    <?php foreach ($menuOgeleri as $adres => $ad): ?>
      <a href="<?= $adres ?>"<?= str_starts_with($yol, $adres) ? ' aria-current="page"' : '' ?>><?= e($ad) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php endif; ?>
</header>

<main class="kapsayici icerik">
  <?php if (!empty($bildirim)): ?>
    <p class="bildirim bildirim-<?= $bildirim['tur'] === 'hata' ? 'hata' : 'basari' ?>"
       role="<?= $bildirim['tur'] === 'hata' ? 'alert' : 'status' ?>"><?= e($bildirim['mesaj']) ?></p>
  <?php endif; ?>
  <?= $icerik ?>
</main>
</body>
</html>
