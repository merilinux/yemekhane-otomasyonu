<?php $baslik = 'Yönetim'; ?>
<div class="baslik-satir">
  <h1>Yönetim Paneli</h1>
  <a class="dugme" href="/yonetim/menu">+ Yeni menü</a>
</div>
<p class="soluk">Son 7 gün ve önümüzdeki 7 günün menüleri: doluluk ve ortalama puan.</p>

<div class="tablo-kaydir">
  <table class="tablo tablo-kart">
    <thead><tr><th>Tarih</th><th>Yemekhane</th><th>Öğün</th><th>Doluluk</th><th>Puan</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($menuler as $m): ?>
      <tr>
        <td data-label="Tarih"><?= e(tarihTr($m['tarih'])) ?></td>
        <td data-label="Yemekhane"><?= e($m['yemekhane']) ?></td>
        <td data-label="Öğün"><?= e($m['ogun']) ?></td>
        <td data-label="Doluluk">
          <span class="doluluk" style="--oran: <?= min(100, (float)$m['doluluk_yuzde']) ?>%"></span>
          <?= (int)$m['rezerve'] ?>/<?= (int)$m['kapasite'] ?> (%<?= e($m['doluluk_yuzde']) ?>)
        </td>
        <td data-label="Puan"><?= $m['ortalama_puan'] === null ? '<span class="soluk">—</span>' : e($m['ortalama_puan']) . ' <span class="soluk">(' . (int)$m['oy_sayisi'] . ' oy)</span>' ?></td>
        <td data-label="İşlem"><a href="/yonetim/menu?id=<?= (int)$m['menu_id'] ?>">Düzenle</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
