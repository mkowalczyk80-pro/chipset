<?php /** Prosty komunikat (błąd, brak dostępu). */ ?>
<section class="card narrow center-text">
  <h1><?= h($title) ?></h1>
  <p><?= h($message) ?></p>
  <p><a class="btn primary" href="<?= url('') ?>"><?= ico('home') ?>Wróć na stronę główną platformy</a></p>
</section>
