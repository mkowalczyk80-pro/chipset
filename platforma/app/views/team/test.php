<?php
/** Ekran testu. Logika: assets/test.js (zegar, autozapis, nawigacja, dziennik aktywności). */
$title = $s['name'];
$total = count($questions);
?>
<div class="test" id="test"
  data-attempt="<?= (int)$a['id'] ?>"
  data-deadline="<?= (int)$a['deadline_at'] ?>"
  data-now="<?= time() ?>"
  data-save="<?= h(url('api/save')) ?>"
  data-event="<?= h(url('api/event')) ?>"
  data-finish="<?= h(url('api/finish')) ?>"
  data-done="<?= h(url('koniec', ['id' => $a['id']])) ?>">
  <header class="test-bar">
    <span class="test-brand"><?= brand_svg() ?></span>
    <div class="test-title">
      <b><?= h($s['name']) ?></b>
      <span><?= h($team['name']) ?></span>
    </div>
    <p class="save-state" id="save-state" role="status" aria-live="polite"><span class="dot"></span><span class="txt">Odpowiedzi zapisują się automatycznie</span></p>
    <button type="button" class="btn-icon fs-btn" id="fs-btn" title="Pełny ekran"><?= ico('expand') ?><span>Pełny ekran</span></button>
    <div class="timer" id="timer" role="timer" aria-label="Pozostały czas">
      <span class="timer-label">Zostało</span>
      <span class="timer-val" id="timer-val">--:--</span>
    </div>
  </header>

  <div class="test-body">
    <nav class="trace" aria-label="Lista pytań">
      <p class="trace-sum"><span id="answered-count"><?= count($answers) ?></span> z <?= $total ?> odpowiedzi</p>
      <ol class="pads" id="pads">
        <?php foreach ($questions as $i => $q): ?>
          <li><button type="button" class="pad<?= isset($answers[(int)$q['id']]) ? ' is-answered' : '' ?><?= $i === 0 ? ' is-current' : '' ?>" data-go="<?= $i + 1 ?>" aria-label="Pytanie <?= $i + 1 ?>"><?= $i + 1 ?></button></li>
        <?php endforeach; ?>
      </ol>
      <p class="trace-legend"><span class="lg answered"></span><span>z odpowiedzią</span><span class="lg flagged"></span><span>do sprawdzenia</span></p>
    </nav>

    <form class="q-stage" id="q-stage" autocomplete="off">
      <?php foreach ($questions as $i => $q) {
          partial('question', ['q' => $q, 'n' => $i + 1, 'total' => $total, 'resp' => $answers[(int)$q['id']] ?? null, 'live' => true]);
      } ?>
      <noscript><div class="flash error"><p>Test wymaga włączonego JavaScriptu w przeglądarce. Poproś nauczyciela o pomoc.</p></div></noscript>
    </form>
  </div>

  <footer class="test-nav">
    <button type="button" class="btn line" id="prev"><?= ico('left') ?>Poprzednie</button>
    <button type="button" class="btn flag-btn" id="flag" aria-pressed="false"><?= ico('flag') ?><span>Oznacz do sprawdzenia</span></button>
    <button type="button" class="btn primary" id="next">Następne<?= ico('right') ?></button>
    <button type="button" class="btn cta" id="finish"><?= ico('check') ?>Zakończ test</button>
  </footer>

  <div class="leave-warn" id="leave-warn" hidden role="alert">
    <?= ico('alert') ?><p><b>Opuszczono okno testu.</b> Komisja widzi w dzienniku każde przełączenie karty lub programu. Wróćcie do pytań.</p>
    <button type="button" class="btn-icon" data-close-warn title="Zamknij"><?= ico('x') ?></button>
  </div>

  <dialog class="confirm" id="finish-dialog" aria-labelledby="finish-h">
    <h2 id="finish-h">Zakończyć test?</h2>
    <p id="finish-summary"></p>
    <p>Po zakończeniu nie będzie można już zmienić odpowiedzi.</p>
    <div class="btns">
      <button type="button" class="btn line" data-close>Wróć do pytań</button>
      <button type="button" class="btn cta" id="finish-confirm"><?= ico('check') ?>Zakończ i wyślij</button>
    </div>
  </dialog>
</div>
