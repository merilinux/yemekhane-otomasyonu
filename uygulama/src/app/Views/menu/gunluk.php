<?php $baslik = 'Günün Menüsü'; ?>
<h1>Günün Menüsü</h1>

<form method="get" action="/menu" class="filtre">
  <div>
    <label for="yemekhane">Yemekhane</label>
    <select id="yemekhane" name="yemekhane">
      <?php foreach ($yemekhaneler as $y): ?>
        <option value="<?= $y['id'] ?>"<?= (int)$y['id'] === $secim['yemekhane'] ? ' selected' : '' ?>><?= e($y['ad']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <label for="ogun">Öğün</label>
    <select id="ogun" name="ogun">
      <?php foreach ($ogunler as $o): ?>
        <option value="<?= $o['id'] ?>"<?= (int)$o['id'] === $secim['ogun'] ? ' selected' : '' ?>><?= e($o['ad']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <label for="tarih">Tarih</label>
    <input id="tarih" name="tarih" type="date" value="<?= e($secim['tarih']) ?>">
  </div>
  <button type="submit" class="dugme">Göster</button>
</form>

<?php if ($menu === null): ?>
  <p class="bildirim">Seçilen gün ve öğün için menü yok.</p>
<?php else: ?>
  <section class="kart">
    <div class="menu-ust">
      <div>
        <h2><?= e($menu['yemekhane']) ?> · <?= e($menu['ogun']) ?></h2>
        <p class="soluk"><?= e(tarihTr($menu['tarih'])) ?> · Rezervasyon son: <?= e(zamanTr($menu['rezervasyon_son'])) ?></p>
      </div>
      <p class="toplam-kalori"><strong><?= (int)$menu['toplam_kalori'] ?></strong> kcal<br><span class="soluk">toplam</span></p>
    </div>
    <?php if ($menu['uyari_sayisi'] > 0): ?>
      <p class="bildirim bildirim-uyari" role="alert">⚠ Bu menüde profilinizde seçtiğiniz alerjenleri içeren <?= (int)$menu['uyari_sayisi'] ?> yemek var.</p>
    <?php endif; ?>
    <ul class="yemek-listesi">
      <?php foreach ($menu['yemekler'] as $y): ?>
        <li<?= $y['uyari'] ? ' class="uyarili"' : '' ?>>
          <span class="kategori"><?= e($y['kategori']) ?></span>
          <span class="yemek-ad"><?= e($y['yemek']) ?>
            <?php if ($y['vejetaryen']): ?><span class="rozet rozet-yesil" title="Vejetaryen">V</span><?php endif; ?>
          </span>
          <span class="kalori"><?= (int)$y['kalori'] ?> kcal</span>
          <?php if ($y['alerjenler']): ?>
            <span class="alerjen"><?= $y['uyari'] ? '⚠ Alerjeniniz · ' : '' ?>Alerjen: <?= e($y['alerjenler']) ?></span>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <p class="fiyatlar">Öğrenci: <strong><?= tl($menu['ogrenci_fiyati']) ?></strong> · Personel: <strong><?= tl($menu['personel_fiyati']) ?></strong>
      <?php if ($menu['yarim_ogrenci_fiyati'] !== null): ?>
        <br>Yarım porsiyon: öğrenci <strong><?= tl($menu['yarim_ogrenci_fiyati']) ?></strong> · personel <strong><?= tl($menu['yarim_personel_fiyati']) ?></strong>
      <?php endif; ?>
    </p>
    <p><a class="dugme" href="/haftalik?yemekhane=<?= $secim['yemekhane'] ?>">Rezervasyon yap</a></p>
  </section>
<?php endif; ?>
