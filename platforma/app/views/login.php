<?php $title = 'Logowanie'; ?>
<div class="login-wrap">
  <section class="login-intro">
    <a class="brand big" href="<?= url('login') ?>"><?= brand_svg() ?><span><b>Chipset</b><span>Wojewódzki Konkurs Informatyczny</span></span></a>
    <h1>Platforma konkursowa</h1>
    <p class="lede">Tutaj drużyny rozwiązują test I etapu i część teoretyczną finału, a komisja przygotowuje pytania i sprawdza wyniki.</p>
    <ul class="ticks">
      <li><?= ico('clock') ?><span>Test trwa 30 minut od kliknięcia „Rozpocznij test”. Zegar widać przez cały czas.</span></li>
      <li><?= ico('wifi') ?><span>Każda odpowiedź zapisuje się od razu. Po zaniku internetu wystarczy odświeżyć stronę i zalogować się ponownie.</span></li>
      <li><?= ico('key') ?><span>Login i hasło drużyny przekazuje opiekun. Kod dostępu do testu podaje nauczyciel w sali.</span></li>
    </ul>
  </section>
  <section class="card login-card" aria-labelledby="login-h">
    <h2 id="login-h">Zaloguj się</h2>
    <?php if ($error): ?><div class="flash error" role="alert"><?= ico('alert') ?><p><?= h($error) ?></p></div><?php endif; ?>
    <form method="post" action="<?= url('login') ?>" class="form">
      <?= csrf_field() ?>
      <label class="field"><span>Login</span><input name="login" value="<?= h($login) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus></label>
      <label class="field"><span>Hasło</span><input type="password" name="password" autocomplete="current-password" required></label>
      <button class="btn cta wide" type="submit"><?= ico('play') ?>Zaloguj się</button>
    </form>
    <p class="small">Drużyna loguje się jednym kontem na jednym komputerze. Zalogowanie na drugim komputerze zamyka sesję na pierwszym.</p>
    <p class="small links"><a href="<?= url('wyniki') ?>">Opublikowane wyniki</a><a href="../index.html">Strona konkursu</a></p>
  </section>
</div>
