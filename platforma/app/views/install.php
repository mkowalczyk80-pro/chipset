<?php $title = 'Pierwsze uruchomienie'; ?>
<section class="card narrow">
  <a class="brand" href="<?= url('install') ?>"><?= brand_svg() ?><span><b>Chipset</b><span>Platforma konkursowa</span></span></a>
  <h1>Pierwsze uruchomienie</h1>
  <p>Baza danych jest gotowa. Utwórz konto administratora konkursu. Kolejne konta dla komisji dodasz później w panelu.</p>
  <?php foreach ($errors as $e): ?><div class="flash error" role="alert"><?= ico('alert') ?><p><?= h($e) ?></p></div><?php endforeach; ?>
  <form method="post" action="<?= url('install') ?>" class="form">
    <?= csrf_field() ?>
    <label class="field"><span>Imię i nazwisko</span><input name="name" value="<?= h($data['name']) ?>" required autocomplete="name"></label>
    <label class="field"><span>Login</span><input name="login" value="<?= h($data['login']) ?>" required autocapitalize="none" spellcheck="false" autocomplete="username"></label>
    <label class="field"><span>Hasło (co najmniej 10 znaków)</span><input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
    <label class="field"><span>Powtórz hasło</span><input type="password" name="password2" required minlength="10" autocomplete="new-password"></label>
    <button class="btn cta wide" type="submit"><?= ico('check') ?>Utwórz konto administratora</button>
  </form>
</section>
