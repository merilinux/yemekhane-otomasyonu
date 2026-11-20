<?php $baslik = 'Haftalık Menü'; ?>
<h1>Haftalık Menü ve Rezervasyon</h1>

<form method="get" action="/haftalik" class="filtre">
  <div>
    <label for="yemekhane">Yemekhane</label>
    <select id="yemekhane" name="yemekhane">
      <?php foreach ($yemekhaneler as $y): ?>
        <option value="<?= $y['id'] ?>"<?= (int)$y['id'] === $yemekhaneId ? ' selected' : '' ?>><?= e($y['ad']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button type="submit" class="dugme">Göster</button>
</form>

<?php if ($gunler === []): ?>
  <p class="bildirim">Önümüzdeki 7 gün için bu yemekhanede menü yok.</p>
<?php endif; ?>

<?php foreach ($gunler as $tarih => $ogunler): ?>
  <section class="gun">
    <h2><?= e(tarihTr($tarih)) ?></h2>
    <div class="ogun-kartlari">
      <?php foreach ($ogunler as $o): ?>
        <article class="kart ogun-kart">
          <header>
            <h3><?= e($o['ogun']) ?></h3>
            <span class="fiyat"><?= tl($o['fiyat']) ?></span>
          </header>
          <p class="yemekler"><?= e($o['yemekler']) ?></p>
          <p class="soluk kucuk"><?= (int)$o['toplam_kalori'] ?> kcal · Son: <?= e(zamanTr($o['rezervasyon_son'])) ?></p>
          <?php if ($o['alerjen_uyarisi']): ?>
            <p class="alerjen kucuk">⚠ Alerjeninizi içeren yemek var</p>
          <?php endif; ?>
          <p class="bos-yer"><strong><?= (int)$o['bos_yer'] ?></strong> / <?= (int)$o['kapasite'] ?> boş yer</p>

          <?php if (in_array($o['rezervasyon_durumu'], ['aktif', 'kullanildi'], true)): ?>
            <p class="rozet rozet-yesil">Rezervasyonunuz var</p>
          <?php elseif ($o['suresi_doldu']): ?>
            <button class="dugme genis" disabled>Süre doldu</button>
          <?php elseif ((int)$o['bos_yer'] <= 0): ?>
            <button class="dugme genis" disabled>Kapasite dolu</button>
          <?php else: ?>
            <form method="post" action="/rezervasyon">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="menu_id" value="<?= (int)$o['menu_id'] ?>">
              <input type="hidden" name="yemekhane" value="<?= $yemekhaneId ?>">
              <?php if ($o['yarim_fiyat'] !== null): ?>
                <fieldset class="porsiyon">
                  <legend class="gizli">Porsiyon</legend>
                  <label><input type="radio" name="porsiyon" value="tam" checked> Tam · <?= tl($o['fiyat']) ?></label>
                  <label><input type="radio" name="porsiyon" value="yarim"> Yarım · <?= tl($o['yarim_fiyat']) ?></label>
                </fieldset>
              <?php else: ?>
                <input type="hidden" name="porsiyon" value="tam">
              <?php endif; ?>
              <button type="submit" class="dugme genis">Rezervasyon yap</button>
            </form>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
<?php endforeach; ?>
