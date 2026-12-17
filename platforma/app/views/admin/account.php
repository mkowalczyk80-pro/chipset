<?php $title = 'Moje konto'; ?>
<div class="page-head"><div><h1>Moje konto</h1><p><?= h($u['name']) ?>, <?= h(role_name($u['role'])) ?>, login <b><?= h($u['login']) ?></b></p></div></div>
<section class="box narrow-box">
  <h2><?= ico('key') ?>Zmień hasło</h2>
  <?php foreach ($errors as $e): ?><div class="flash error" role="alert"><?= ico('alert') ?><p><?= h($e) ?></p></div><?php endforeach; ?>
  <form method="post" action="<?= url('admin/konto') ?>" class="form">
    <?= csrf_field() ?>
    <label class="field"><span>Obecne hasło</span><input type="password" name="old" required autocomplete="current-password"></label>
    <label class="field"><span>Nowe hasło (co najmniej 10 znaków)</span><input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
    <label class="field"><span>Powtórz nowe hasło</span><input type="password" name="password2" required minlength="10" autocomplete="new-password"></label>
    <button class="btn primary" type="submit"><?= ico('check') ?>Zmień hasło</button>
  </form>
</section>
