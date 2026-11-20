<?php
$baslik = 'Rezervasyonlarım';
$durumAdi = ['aktif' => 'Aktif', 'kullanildi' => 'Kullanıldı', 'iptal' => 'İptal'];
?>
<h1>Rezervasyonlarım</h1>

<?php if ($rezervasyonlar === []): ?>
  <p class="bildirim">Henüz rezervasyonunuz yok. <a href="/haftalik">Haftalık menüye göz atın.</a></p>
<?php else: ?>
  <div class="tablo-kaydir">
    <table class="tablo tablo-kart">
      <thead><tr><th>Tarih</th><th>Yemekhane</th><th>Öğün</th><th>Porsiyon</th><th>Ücret</th><th>Durum</th><th>İşlem</th></tr></thead>
      <tbody>
      <?php foreach ($rezervasyonlar as $r): ?>
        <tr>
          <td data-label="Tarih"><?= e(tarihTr($r['tarih'])) ?></td>
          <td data-label="Yemekhane"><?= e($r['yemekhane']) ?></td>
          <td data-label="Öğün"><?= e($r['ogun']) ?></td>
          <td data-label="Porsiyon"><?= $r['porsiyon'] === 'yarim' ? 'Yarım' : 'Tam' ?></td>
          <td data-label="Ücret"><?= tl($r['ucret']) ?></td>
          <td data-label="Durum"><span class="durum durum-<?= e($r['durum']) ?>"><?= e($durumAdi[$r['durum']]) ?></span></td>
          <td data-label="İşlem">
            <?php if ($r['iptal_edilebilir']): ?>
              <form method="post" action="/rezervasyon/iptal" onsubmit="return confirm('Rezervasyon iptal edilsin mi? Ücret bakiyenize iade edilir.');">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="rezervasyon_id" value="<?= (int)$r['id'] ?>">
                <button type="submit" class="dugme-cizgi kucuk">İptal et</button>
              </form>
            <?php elseif ($r['durum'] === 'kullanildi' && !$r['degerlendirildi']): ?>
              <a href="/degerlendirme/form?menu=<?= (int)$r['menu_id'] ?>">Değerlendir</a>
            <?php elseif ($r['durum'] === 'aktif'): ?>
              <span class="soluk kucuk">İptal süresi doldu</span>
            <?php else: ?>
              <span class="soluk">—</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
