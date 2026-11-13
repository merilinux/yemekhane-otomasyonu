<?php $baslik = 'Değerlendirme'; ?>
<h1>Değerlendirme</h1>
<p class="soluk">Yalnızca turnikeden geçerek kullandığınız menüleri değerlendirebilirsiniz.</p>

<?php if ($menuler === []): ?>
  <p class="bildirim">Henüz kullandığınız bir menü yok.</p>
<?php else: ?>
  <div class="tablo-kaydir">
    <table class="tablo tablo-kart">
      <thead><tr><th>Tarih</th><th>Yemekhane</th><th>Öğün</th><th>Puanınız</th><th>Yorum</th></tr></thead>
      <tbody>
      <?php foreach ($menuler as $m): ?>
        <tr>
          <td data-label="Tarih"><?= e(tarihTr($m['tarih'])) ?></td>
          <td data-label="Yemekhane"><?= e($m['yemekhane']) ?></td>
          <td data-label="Öğün"><?= e($m['ogun']) ?></td>
          <?php if ($m['puan'] === null): ?>
            <td data-label="Puan" colspan="2"><a class="dugme kucuk" href="/degerlendirme/form?menu=<?= (int)$m['menu_id'] ?>">Değerlendir</a></td>
          <?php else: ?>
            <td data-label="Puanınız"><span class="yildiz" aria-label="<?= (int)$m['puan'] ?> / 5"><?= str_repeat('★', (int)$m['puan']) . str_repeat('☆', 5 - (int)$m['puan']) ?></span></td>
            <td data-label="Yorum"><?= e($m['yorum'] ?? '') ?></td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
