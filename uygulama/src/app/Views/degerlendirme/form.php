<?php $baslik = 'Menüyü değerlendir'; ?>
<section class="kart dar">
  <h1>Menüyü değerlendir</h1>
  <p class="soluk"><?= e($menu['yemekhane']) ?> · <?= e($menu['ogun']) ?> · <?= e(tarihTr($menu['tarih'])) ?></p>
  <form method="post" action="/degerlendirme" class="form">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="menu_id" value="<?= (int)$menu['menu_id'] ?>">
    <fieldset class="puan-sec">
      <legend>Puanınız</legend>
      <?php for ($i = 1; $i <= 5; $i++): ?>
        <label><input type="radio" name="puan" value="<?= $i ?>" required> <?= $i ?></label>
      <?php endfor; ?>
    </fieldset>
    <div>
      <label for="yorum">Yorum (isteğe bağlı)</label>
      <textarea id="yorum" name="yorum" rows="3" maxlength="500"></textarea>
    </div>
    <button type="submit" class="dugme genis">Gönder</button>
  </form>
</section>
