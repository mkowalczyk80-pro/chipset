<?php
$title = 'Wyniki: ' . $s['name'];
$rows = $ranking['rows'];
$tasks = $ranking['tasks'];
$n = (int)$s['qualify_count'];
$cut = null;
foreach ($rows as $i => $r) {
    if ($i === $n - 1) {
        $cut = $r;
    }
}
$ties25 = $cut ? array_filter($rows, fn ($r) => $r['total'] === $cut['total'] && $r['place'] !== null) : [];
?>
<div class="page-head">
  <div>
    <h1>Wyniki: <?= h($s['name']) ?></h1>
    <p>Kolejność: punkty, a przy remisie krótszy czas testu. <?= $tasks ? 'Wynik to suma testu i zadań praktycznych.' : 'Maksimum: ' . pts($max) . ' pkt.' ?> <?= (int)$s['results_published'] ? '<b class="ok-txt">Opublikowane.</b>' : 'Nieopublikowane: drużyny jeszcze ich nie widzą.' ?></p>
  </div>
  <form method="get" action="./" class="inline-form">
    <input type="hidden" name="r" value="admin/wyniki">
    <select name="etap" aria-label="Etap" data-autosubmit><?php foreach ($stages as $st): ?><option value="<?= (int)$st['id'] ?>"<?= (int)$s['id'] === (int)$st['id'] ? ' selected' : '' ?>><?= h($st['name']) ?></option><?php endforeach; ?></select>
  </form>
</div>

<div class="action-row">
  <a class="btn line" href="<?= url('admin/wyniki/eksport', ['etap' => $s['id']]) ?>"><?= ico('download') ?>Eksport do Excela (CSV)</a>
  <a class="btn line" href="<?= url('admin/statystyki', ['etap' => $s['id']]) ?>"><?= ico('chart') ?>Trudność pytań</a>
  <?php if ($tasks): ?><a class="btn line" href="<?= url('admin/praktyczne', ['etap' => $s['id']]) ?>"><?= ico('tools') ?>Wpisz punkty za zadania praktyczne</a><?php endif; ?>
  <?php if (is_admin()): ?>
    <?php if ($next): ?>
      <form method="post" action="<?= url('admin/wyniki/kwalifikuj', ['etap' => $s['id']]) ?>"><?= csrf_field() ?>
        <button class="btn primary" type="submit" data-confirm="Zapisać <?= $n ?> najlepszych drużyn jako zakwalifikowane do etapu „<?= h($next['name']) ?>”? Obecna lista tego etapu zostanie zastąpiona."><?= ico('trophy') ?>Zakwalifikuj <?= $n ?> najlepszych do „<?= h($next['name']) ?>”</button>
      </form>
    <?php endif; ?>
    <form method="post" action="<?= url('admin/wyniki/publikuj', ['etap' => $s['id']]) ?>"><?= csrf_field() ?>
      <?php if ((int)$s['results_published']): ?>
        <button class="btn line" name="publish" value="0"><?= ico('eye') ?>Ukryj wyniki</button>
      <?php else: ?>
        <button class="btn cta" name="publish" value="1" data-confirm="Opublikować wyniki? Drużyny zobaczą swoje miejsce, a ranking pojawi się na stronie wyników."><?= ico('eye') ?>Opublikuj wyniki</button>
      <?php endif; ?>
    </form>
  <?php endif; ?>
</div>
<?php if (count($ties25) > 1 && $cut && $cut['time'] !== null): ?>
  <p class="warn-line"><?= ico('info') ?>Na granicy awansu (<?= $n ?>. miejsce) <?= plural(count($ties25), 'drużyna ma', 'drużyny mają', 'drużyn ma') ?> <?= pts($cut['total']) ?> pkt. Rozstrzyga czas testu, tak jak w regulaminie.</p>
<?php endif; ?>

<div class="table-wrap">
<table class="tbl ranking">
  <thead><tr>
    <th class="num">Miejsce</th><th>Drużyna</th><th class="num">Test</th><th class="num">Czas</th>
    <?php foreach ($tasks as $t): ?><th class="num" title="<?= h($t['name']) ?>"><?= h(mb_strimwidth($t['name'], 0, 18, '…')) ?><small>max <?= pts($t['max_points']) ?></small></th><?php endforeach; ?>
    <?php if ($tasks): ?><th class="num">Razem</th><?php endif; ?>
    <th>Dziennik</th><th></th>
  </tr></thead>
  <tbody>
  <?php foreach ($rows as $i => $r): $t = $r['team']; $isQ = isset($qualified[(int)$t['id']]); ?>
    <tr class="<?= $i === $n - 1 && $n ? 'cutline ' : '' ?><?= $r['place'] === null ? 'muted' : '' ?><?= $isQ ? ' qualified' : '' ?>">
      <td class="num place"><?php if ($r['place']): ?><span class="medal p<?= min(4, (int)$r['place']) ?>"><?= (int)$r['place'] ?></span><?php else: ?>–<?php endif; ?></td>
      <td><b><?= h($t['name']) ?></b><?= $isQ ? ' <span class="pill ok">' . ico('trophy') . 'finał</span>' : '' ?><?= !empty($r['tie']) ? ' <span class="pill warn" title="Te same punkty i czas co inna drużyna">remis</span>' : '' ?><span class="sub"><?= h(implode(', ', array_filter([$t['member1'], $t['member2']]))) ?></span></td>
      <td class="num"><?= $r['status'] === 'none' ? '<span class="small">nie przystąpiła</span>' : ($r['status'] === 'running' ? '<span class="pill live">pisze</span>' : '<b>' . pts($r['test']) . '</b>') ?></td>
      <td class="num mono"><?= fmt_dur($r['time']) ?></td>
      <?php foreach ($tasks as $task): ?><td class="num"><?= pts($r['tasks'][(int)$task['id']] ?? null) ?></td><?php endforeach; ?>
      <?php if ($tasks): ?><td class="num"><b><?= pts($r['total']) ?></b></td><?php endif; ?>
      <td><?= $r['attempt'] && (int)$r['attempt']['events_count'] ? '<span class="pill ' . ((int)$r['attempt']['events_count'] > 5 ? 'warn' : '') . '">' . (int)$r['attempt']['events_count'] . '</span>' : '' ?></td>
      <td><?php if ($r['attempt']): ?><a href="<?= url('admin/podejscie', ['id' => $r['attempt']['id']]) ?>" title="Przegląd pracy"><?= ico('eye') ?></a><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php if ((int)$s['results_published']): ?><p class="small">Publiczna lista: <a href="<?= url('wyniki', ['etap' => $s['id']]) ?>"><?= h(url('wyniki', ['etap' => $s['id']])) ?></a> (szkoła, miejscowość i punkty, bez nazwisk uczniów).</p><?php endif; ?>
