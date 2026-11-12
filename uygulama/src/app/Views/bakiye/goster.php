<?php
$baslik = 'Bakiye';
$turAdi = ['yukleme' => 'Yükleme', 'rezervasyon' => 'Rezervasyon', 'iade' => 'İade'];
?>
<h1>Bakiye</h1>

<div class="bakiye-ust">
  <section class="kart bakiye-kart">
    <p class="soluk">Güncel bakiye</p>
    <p class="bakiye-tutar"><?= tl($bakiye) ?></p>
  </section>
  <section class="kart">
    <h2>Bakiye yükle</h2>
    <form method="post" action="/bakiye/yukle" class="satir-form">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <div>
        <label for="tutar">Tutar (10–1000 TL)</label>
        <input id="tutar" name="tutar" type="number" min="10" max="1000" step="0.01" required inputmode="decimal">
      </div>
      <button type="submit" class="dugme">Yükle</button>
    </form>
  </section>
</div>

<h2>Hareket geçmişi</h2>
<?php if ($hareketler === []): ?>
  <p class="bildirim">Henüz hareket yok.</p>
<?php else: ?>
  <div class="tablo-kaydir">
    <table class="tablo tablo-kart">
      <thead><tr><th>Tarih</th><th>İşlem</th><th>Açıklama</th><th class="sag">Tutar</th></tr></thead>
      <tbody>
      <?php foreach ($hareketler as $h): ?>
        <tr>
          <td data-label="Tarih"><?= e(zamanTr($h['olusturma'])) ?></td>
          <td data-label="İşlem"><?= e($turAdi[$h['tur']]) ?></td>
          <td data-label="Açıklama"><?= e($h['aciklama']) ?></td>
          <td data-label="Tutar" class="sag <?= $h['tutar'] < 0 ? 'eksi' : 'arti' ?>"><?= $h['tutar'] > 0 ? '+' : '' ?><?= tl($h['tutar']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
