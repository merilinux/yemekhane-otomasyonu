<?php
$duzenleme = $menu !== null;
$baslik = $duzenleme ? 'Menü düzenle' : 'Yeni menü';
$secili = $menu['yemek_idler'] ?? [];
$kategoriler = [];
foreach ($yemekler as $y) {
    $kategoriler[$y['kategori']][] = $y;
}
?>
<h1><?= e($baslik) ?></h1>
<form method="post" action="/yonetim/menu" class="form kart">
  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
  <input type="hidden" name="id" value="<?= (int)($menu['id'] ?? 0) ?>">

  <div class="form-izgara">
    <div>
      <label for="yemekhane_id">Yemekhane</label>
      <select id="yemekhane_id" name="yemekhane_id"<?= $duzenleme ? ' disabled' : '' ?>>
        <?php foreach ($yemekhaneler as $y): ?>
          <option value="<?= $y['id'] ?>"<?= (int)$y['id'] === (int)($menu['yemekhane_id'] ?? 0) ? ' selected' : '' ?>><?= e($y['ad']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="tarih">Tarih</label>
      <input id="tarih" name="tarih" type="date" required value="<?= e($menu['tarih'] ?? date('Y-m-d', strtotime('+1 day'))) ?>"<?= $duzenleme ? ' disabled' : '' ?>>
    </div>
    <div>
      <label for="ogun_id">Öğün</label>
      <select id="ogun_id" name="ogun_id"<?= $duzenleme ? ' disabled' : '' ?>>
        <?php foreach ($ogunler as $o): ?>
          <option value="<?= $o['id'] ?>"<?= (int)$o['id'] === (int)($menu['ogun_id'] ?? 0) ? ' selected' : '' ?>><?= e($o['ad']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="ogrenci_fiyati">Öğrenci fiyatı (TL)</label>
      <input id="ogrenci_fiyati" name="ogrenci_fiyati" type="number" min="0" step="0.01" required value="<?= e($menu['ogrenci_fiyati'] ?? '') ?>">
    </div>
    <div>
      <label for="personel_fiyati">Personel fiyatı (TL)</label>
      <input id="personel_fiyati" name="personel_fiyati" type="number" min="0" step="0.01" required value="<?= e($menu['personel_fiyati'] ?? '') ?>">
    </div>
  </div>
  <?php if ($duzenleme): ?>
    <p class="soluk kucuk">Rezervasyonlar bu menüye bağlı olduğu için yemekhane, tarih ve öğün değiştirilemez; fiyat ve yemekler güncellenebilir.</p>
  <?php endif; ?>

  <h2>Yemekler</h2>
  <div class="yemek-sec">
    <?php foreach ($kategoriler as $kategori => $liste): ?>
      <fieldset>
        <legend><?= e($kategori) ?></legend>
        <?php foreach ($liste as $y): ?>
          <label class="secim">
            <input type="checkbox" name="yemekler[]" value="<?= (int)$y['id'] ?>"<?= in_array((int)$y['id'], $secili, true) ? ' checked' : '' ?>>
            <?= e($y['ad']) ?> <span class="soluk kucuk"><?= (int)$y['kalori'] ?> kcal</span>
          </label>
        <?php endforeach; ?>
      </fieldset>
    <?php endforeach; ?>
  </div>

  <p><button type="submit" class="dugme">Kaydet</button> <a href="/yonetim">Vazgeç</a></p>
</form>
