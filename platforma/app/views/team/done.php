<?php
/** Po zakończeniu testu. */
$title = 'Test zakończony';
$reasons = ['team' => 'Wysłaliście test.', 'time' => 'Czas minął, więc test został wysłany automatycznie.', 'admin' => 'Test zakończyła komisja.'];
$practice = $s['kind'] === 'practice';
?>
<section class="card narrow done-card">
  <div class="done-badge" aria-hidden="true"><?= ico('check') ?></div>
  <h1>Test zakończony</h1>
  <p class="lede"><?= h($reasons[$a['finish_reason']] ?? 'Test został zapisany.') ?> Zapisaliśmy <?= (int)$answered ?> z <?= (int)$total ?> odpowiedzi.</p>
  <dl class="facts-grid">
    <div><dt>Etap</dt><dd><?= h($s['name']) ?></dd></div>
    <div><dt>Start</dt><dd><?= fmt_time((int)$a['started_at']) ?></dd></div>
    <div><dt>Czas</dt><dd><?= fmt_dur(min((int)$s['duration_min'] * 60, (int)$a['finished_at'] - (int)$a['started_at'])) ?></dd></div>
    <?php if ((int)$s['show_score']): ?><div><dt>Wynik</dt><dd><?= pts($a['score']) ?> / <?= pts($a['max_score']) ?> pkt</dd></div><?php endif; ?>
  </dl>
  <?php if (!(int)$s['show_score']): ?>
    <p>Wyniki ogłosi komisja konkursowa. Zobaczycie je w panelu drużyny i na stronie konkursu.</p>
  <?php endif; ?>
  <p class="btns"><a class="btn primary" href="<?= url('panel') ?>"><?= ico('home') ?>Wróć do panelu drużyny</a></p>
</section>
<?php if ($review): ?>
<section class="review">
  <h2 class="section-title">Wasze odpowiedzi</h2>
  <?php foreach ($review as $i => $r): $ok = $r['points'] >= (float)$r['q']['points']; ?>
    <div class="review-item <?= $ok ? 'ok' : ($r['points'] > 0 ? 'part' : 'bad') ?>">
      <span class="review-mark"><?= ico($ok ? 'check' : 'x') ?></span>
      <div>
        <p class="review-q"><b><?= $i + 1 ?>.</b> <?= fmt_body($r['q']['body']) ?></p>
        <p class="small"><?= pts($r['points']) ?> z <?= pts($r['q']['points']) ?> pkt<?php if (!$ok): ?>. Poprawnie: <?php
          if ($r['q']['type'] === 'short') { echo h(strtok((string)$r['q']['accepted'], "\n")); }
          else { echo h(implode(', ', array_map(fn ($o) => $o['body'] !== '' ? $o['body'] : 'obraz', array_filter($r['q']['options'], fn ($o) => (int)$o['correct'])))); }
        ?><?php endif; ?></p>
        <?php if ($r['q']['explanation']): ?><p class="small"><?= fmt_body($r['q']['explanation']) ?></p><?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</section>
<?php endif; ?>
