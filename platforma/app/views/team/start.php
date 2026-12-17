<?php
/** Ekran przed rozpoczęciem testu: zasady i kod dostępu. */
$title = $s['name'];
$practice = $s['kind'] === 'practice';
?>
<section class="card narrow start-card">
  <p class="kicker"><?= h($team['name']) ?></p>
  <h1><?= h($s['name']) ?></h1>
  <?php if ($s['description']): ?><p class="lede"><?= fmt_body($s['description']) ?></p><?php endif; ?>
  <dl class="facts-grid">
    <div><dt>Czas</dt><dd><?= (int)$s['duration_min'] ?> min</dd></div>
    <div><dt>Pytania</dt><dd><?= (int)$count ?></dd></div>
    <div><dt>Podejścia</dt><dd><?= $practice ? 'bez limitu' : 'jedno' ?></dd></div>
  </dl>
  <ul class="ticks">
    <li><?= ico('clock') ?><span>Zegar rusza po kliknięciu „Rozpocznij test” i nie zatrzymuje się, także po zamknięciu strony.<?php if (!$practice && $s['closes_at']): ?> Test zamyka się najpóźniej o <?= date('H:i', (int)$s['closes_at']) ?>.<?php endif; ?></span></li>
    <li><?= ico('wifi') ?><span>Odpowiedzi zapisują się same. Możecie wracać do pytań i zmieniać odpowiedzi aż do wysłania testu.</span></li>
    <li><?= ico('eye') ?><span>Nie przełączajcie kart ani programów. Każde wyjście z okna testu trafia do dziennika, który widzi komisja.</span></li>
  </ul>
  <?php if ($error): ?><div class="flash error" role="alert"><?= ico('alert') ?><p><?= h($error) ?></p></div><?php endif; ?>
  <?php if ($state === 'open'): ?>
    <form method="post" action="<?= url('start', ['etap' => $s['id']]) ?>" class="form start-form" data-once>
      <?= csrf_field() ?>
      <?php if ($s['access_code']): ?>
        <label class="field code-field"><span>Kod dostępu od nauczyciela</span><input name="code" required autocomplete="off" autocapitalize="characters" spellcheck="false" inputmode="text" maxlength="20" autofocus></label>
      <?php endif; ?>
      <button class="btn cta wide" type="submit"><?= ico('play') ?>Rozpocznij test</button>
    </form>
  <?php elseif ($state === 'soon'): ?>
    <p class="state-text">Test będzie można rozpocząć <?= fmt_dt((int)$s['opens_at']) ?>.</p>
  <?php else: ?>
    <p class="state-text">Czas na rozpoczęcie tego testu już minął.</p>
  <?php endif; ?>
  <p><a href="<?= url('panel') ?>"><?= ico('left') ?>Wróć do panelu drużyny</a></p>
</section>
