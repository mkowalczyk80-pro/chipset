<?php $title = 'Zadania praktyczne'; ?>
<div class="page-head">
  <div>
    <p class="crumbs"><a href="<?= url('admin/wyniki', ['etap' => $s['id']]) ?>"><?= ico('left') ?>Wyniki etapu</a></p>
    <h1>Zadania praktyczne: <?= h($s['name']) ?></h1>
    <p>Wpisz punkty za każde zadanie. Puste pole oznacza „jeszcze nie sprawdzone”. Suma trafia od razu do wyników etapu.</p>
  </div>
  <?php if (count($stages) > 1): ?>
  <form method="get" action="./" class="inline-form">
    <input type="hidden" name="r" value="admin/praktyczne">
    <select name="etap" aria-label="Etap" data-autosubmit><?php foreach ($stages as $st): ?><option value="<?= (int)$st['id'] ?>"<?= (int)$s['id'] === (int)$st['id'] ? ' selected' : '' ?>><?= h($st['name']) ?></option><?php endforeach; ?></select>
  </form>
  <?php endif; ?>
</div>
<?php if (!$tasks): ?>
  <div class="empty"><?= ico('tools') ?><p>Ten etap nie ma zadań praktycznych. Dodasz je w ustawieniach etapu.</p><?php if (is_admin()): ?><a class="btn primary" href="<?= url('admin/etap', ['id' => $s['id']]) ?>"><?= ico('settings') ?>Ustawienia etapu</a><?php endif; ?></div>
<?php elseif (!$teams): ?>
  <div class="empty"><?= ico('users') ?><p>Brak drużyn dopuszczonych do tego etapu. Zakwalifikuj je na stronie wyników poprzedniego etapu.</p></div>
<?php else: ?>
<form method="post" action="<?= url('admin/praktyczne', ['etap' => $s['id']]) ?>">
  <?= csrf_field() ?>
  <div class="table-wrap">
  <table class="tbl practical-tbl">
    <thead><tr><th>Drużyna</th><?php foreach ($tasks as $t): ?><th class="num"><?= h($t['name']) ?><small>0–<?= pts($t['max_points']) ?></small></th><?php endforeach; ?><th class="num">Suma</th></tr></thead>
    <tbody>
      <?php foreach ($teams as $team): $sum = null; ?>
        <tr>
          <td><b><?= h($team['name']) ?></b><span class="sub"><?= h(implode(', ', array_filter([$team['member1'], $team['member2']]))) ?></span></td>
          <?php foreach ($tasks as $t): $v = $scores[(int)$team['id']][(int)$t['id']] ?? null; if ($v !== null) { $sum = ($sum ?? 0) + (float)$v; } ?>
            <td class="num"><input class="pts-input" name="p[<?= (int)$team['id'] ?>][<?= (int)$t['id'] ?>]" value="<?= $v === null ? '' : h(pts($v)) ?>" inputmode="decimal" aria-label="<?= h($team['name'] . ': ' . $t['name']) ?>"></td>
          <?php endforeach; ?>
          <td class="num"><b><?= pts($sum) ?></b></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <div class="form-bar sticky-bar"><span class="small">Zapis nie zmienia punktów testu.</span><button class="btn cta" type="submit"><?= ico('check') ?>Zapisz punkty</button></div>
</form>
<?php endif; ?>
