<?php $baslik = 'Profil'; ?>
<h1>Profil</h1>
<section class="kart dar">
  <h2>Alerjenlerim</h2>
  <p class="soluk">Seçtiğiniz alerjenleri içeren yemekler menüde uyarıyla gösterilir.</p>
  <form method="post" action="/profil" class="form">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <fieldset class="alerjen-sec">
      <legend>Alerjenler</legend>
      <?php foreach ($alerjenler as $a): ?>
        <label class="secim">
          <input type="checkbox" name="alerjenler[]" value="<?= (int)$a['id'] ?>"<?= in_array((int)$a['id'], $seciliIdler, true) ? ' checked' : '' ?>>
          <?= e($a['ad']) ?>
        </label>
      <?php endforeach; ?>
    </fieldset>
    <button type="submit" class="dugme">Kaydet</button>
  </form>
</section>
