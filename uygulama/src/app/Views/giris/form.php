<?php $baslik = 'Giriş'; ?>
<section class="kart giris-kart">
  <h1>Giriş yap</h1>
  <p class="soluk">Kampüs e-posta adresiniz ve şifrenizle giriş yapın.</p>
  <form method="post" action="/giris" class="form">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <div>
      <label for="eposta">E-posta</label>
      <input id="eposta" name="eposta" type="email" required autocomplete="username" value="<?= e($eposta) ?>">
    </div>
    <div>
      <label for="sifre">Şifre</label>
      <input id="sifre" name="sifre" type="password" required autocomplete="current-password">
    </div>
    <button type="submit" class="dugme genis">Giriş yap</button>
  </form>
</section>
