<?php
$title = 'Praca: ' . $team['name'];
$letters = 'ABCDEFGHIJ';
$running = !$a['finished_at'];
?>
<div class="page-head">
  <div>
    <p class="crumbs"><a href="<?= url('admin/wyniki', ['etap' => $s['id']]) ?>"><?= ico('left') ?>Wyniki: <?= h($s['name']) ?></a></p>
    <h1><?= h($team['name']) ?></h1>
    <p><?= h($team['school']) ?><?= $team['city'] ? ', ' . h($team['city']) : '' ?>. <?= h(implode(' i ', array_filter([$team['member1'], $team['member2']]))) ?></p>
  </div>
  <div class="score-box">
    <span class="kpi-num"><?= $running ? '…' : pts($a['score']) ?></span><span class="kpi-lbl">z <?= pts($a['max_score']) ?> pkt</span>
  </div>
</div>

<dl class="facts-grid wide">
  <div><dt>Start</dt><dd><?= fmt_dt((int)$a['started_at'], true) ?></dd></div>
  <div><dt>Koniec</dt><dd><?= $running ? 'w trakcie (do ' . fmt_time((int)$a['deadline_at']) . ')' : fmt_dt((int)$a['finished_at'], true) ?></dd></div>
  <div><dt>Czas</dt><dd><?= $running ? '–' : fmt_dur(min((int)$s['duration_min'] * 60, (int)$a['finished_at'] - (int)$a['started_at'])) ?></dd></div>
  <div><dt>Zakończenie</dt><dd><?= h(['team' => 'wysłany przez drużynę', 'time' => 'koniec czasu', 'admin' => 'przez komisję'][$a['finish_reason']] ?? '–') ?></dd></div>
  <div><dt>Komputer</dt><dd class="small"><?= h($a['ip']) ?></dd></div>
</dl>

<div class="action-row">
  <?php if ($running): ?>
    <form method="post" action="<?= url('admin/podejscie', ['id' => $a['id']]) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="finish"><button class="btn line" data-confirm="Zakończyć test tej drużyny teraz?"><?= ico('x') ?>Zakończ test drużyny</button></form>
  <?php endif; ?>
  <?php if (is_admin()): ?>
    <form method="post" action="<?= url('admin/podejscie', ['id' => $a['id']]) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="extend">
      <label class="small">Dodaj czas (np. po awarii komputera) <input type="number" name="minutes" value="5" min="1" max="60" class="pts-input"> min</label>
      <button class="btn line" data-confirm="Dodać drużynie czas<?= $running ? '' : ' i ponownie otworzyć zakończony test' ?>?"><?= ico('clock') ?><?= $running ? 'Wydłuż' : 'Otwórz ponownie' ?></button>
    </form>
    <form method="post" action="<?= url('admin/podejscie', ['id' => $a['id']]) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><button class="btn line danger" data-confirm="Usunąć to podejście razem z odpowiedziami? Drużyna będzie mogła zacząć test od nowa. Tego nie da się cofnąć."><?= ico('trash') ?>Usuń podejście</button></form>
  <?php endif; ?>
</div>

<div class="cols attempt-cols">
  <form method="post" action="<?= url('admin/podejscie', ['id' => $a['id']]) ?>" class="answers-review">
    <?= csrf_field() ?><input type="hidden" name="action" value="override">
    <h2 class="section-title">Odpowiedzi</h2>
    <?php foreach ($layout['q'] as $i => $qid): if (!isset($qs[$qid])) continue; $q = $qs[$qid]; $ans = $answers[$qid] ?? null; $resp = $ans ? json_decode((string)$ans['response'], true) : null;
        $auto = $ans ? (float)$ans['points'] : 0.0; $ov = $ans['override_points'] ?? null; $final = $ov !== null ? (float)$ov : $auto; $full = $final >= (float)$q['points']; ?>
      <article class="ans <?= !$ans || $ans['response'] === null ? 'empty' : ($full ? 'ok' : ($final > 0 ? 'part' : 'bad')) ?>">
        <header>
          <b><?= $i + 1 ?>.</b>
          <span class="small"><?= h($cats[(int)$q['category_id']]['name'] ?? '') ?>, <?= h(QUESTION_TYPES[$q['type']]) ?></span>
          <span class="ans-pts"><?= pts($final) ?> / <?= pts($q['points']) ?></span>
        </header>
        <p><?= fmt_body($q['body']) ?></p>
        <?php if ($q['image']): ?><button type="button" class="zoom thumb" data-zoom="<?= upload_url($q['image']) ?>" data-alt="<?= h($q['image_alt']) ?>"><img src="<?= upload_url($q['image']) ?>" alt="<?= h($q['image_alt']) ?>"></button><?php endif; ?>
        <?php if ($q['type'] === 'short'): ?>
          <p class="given">Odpowiedź: <b><?= h($resp['t'] ?? '–') ?></b><br><span class="small">Akceptowane: <?= h(str_replace("\n", ', ', (string)$q['accepted'])) ?></span></p>
        <?php else: $chosen = array_map('intval', (array)($resp['o'] ?? [])); $j = 0; ?>
          <ul class="ans-opts">
            <?php foreach ($layout['o'][$qid] ?? array_keys($q['options']) as $oid): if (!isset($q['options'][$oid])) continue; $o = $q['options'][$oid]; $picked = in_array((int)$oid, $chosen, true); ?>
              <li class="<?= (int)$o['correct'] ? 'key' : '' ?> <?= $picked ? 'picked' : '' ?>">
                <span class="letter"><?= $letters[$j++] ?? '' ?></span>
                <?php if ($o['image']): ?><img src="<?= upload_url($o['image']) ?>" alt="<?= h($o['image_alt']) ?>" class="opt-thumb"><?php endif; ?>
                <span><?= h($o['body']) ?></span>
                <?php if ($picked): ?><span class="tag-picked">zaznaczona</span><?php endif; ?>
                <?php if ((int)$o['correct']): ?><span class="tag-key"><?= ico('check') ?></span><?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <label class="override">Punkty komisji <small>(puste = automatycznie: <?= pts($auto) ?>)</small>
          <input name="ov[<?= (int)$qid ?>]" value="<?= $ov === null ? '' : h(pts($ov)) ?>" inputmode="decimal" class="pts-input"<?= $running ? ' disabled' : '' ?>>
        </label>
      </article>
    <?php endforeach; ?>
    <?php if (!$running): ?><div class="form-bar sticky-bar"><span class="small">Zmiana punktów od razu przelicza wynik i ranking.</span><button class="btn cta" type="submit"><?= ico('check') ?>Zapisz punkty</button></div><?php endif; ?>
  </form>
  <aside>
    <section class="box sticky">
      <h2 class="box-title"><?= ico('list') ?>Dziennik aktywności</h2>
      <?php if (!$events): ?>
        <p class="small">Brak zdarzeń: drużyna nie opuszczała okna testu.</p>
      <?php else: ?>
        <ol class="events">
          <?php foreach ($events as $e): ?>
            <li class="ev-<?= h($e['type']) ?>"><time><?= fmt_time((int)$e['created_at']) ?></time><span><?= h(EVENT_TYPES[$e['type']] ?? $e['type']) ?><?= $e['detail'] ? '<small>' . h($e['detail']) . '</small>' : '' ?></span></li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
      <p class="small">Krótka utrata aktywności okna zdarza się np. przy powiadomieniach systemu. Wiele przejść do innych kart w krótkim czasie warto wyjaśnić z opiekunem.</p>
    </section>
  </aside>
</div>
