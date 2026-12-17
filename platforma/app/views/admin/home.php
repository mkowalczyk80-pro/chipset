<?php
/** Pulpit komisji: stan przygotowań i etapy. */
$title = 'Pulpit';
$checks = [
    [$stats['questions'] > 0, 'Pytania zatwierdzone w banku', $stats['questions'] . ($stats['drafts'] ? ' (+' . $stats['drafts'] . ' szkiców)' : ''), url('admin/pytania')],
    [$stats['teams'] > 0, 'Drużyny w bazie', $stats['teams'] . ' z ' . plural($stats['schools'], 'szkoły', 'szkół', 'szkół'), url('admin/druzyny')],
    [$stats['teams'] > 0 && $stats['no_pass'] === 0, 'Hasła dla drużyn', $stats['no_pass'] ? 'brakuje dla ' . $stats['no_pass'] : 'wygenerowane', url('admin/druzyny')],
    [(bool)$stages, 'Etapy z terminami', (string)count($stages), url('admin/etapy')],
];
?>
<div class="page-head">
  <div>
    <h1>Pulpit</h1>
    <p>XVII edycja konkursu. Stan przygotowań i etapów w jednym miejscu.</p>
  </div>
  <div class="btns">
    <a class="btn cta" href="<?= url('admin/pytanie') ?>"><?= ico('plus') ?>Dodaj pytanie</a>
  </div>
</div>

<div class="kpis">
  <a class="kpi" href="<?= url('admin/druzyny') ?>"><span class="kpi-num"><?= $stats['teams'] ?></span><span class="kpi-lbl">drużyn z <?= plural($stats['schools'], 'szkoły', 'szkół', 'szkół') ?></span></a>
  <a class="kpi" href="<?= url('admin/druzyny') ?>"><span class="kpi-num"><?= $stats['logged'] ?></span><span class="kpi-lbl">drużyn zalogowało się choć raz</span></a>
  <a class="kpi" href="<?= url('admin/pytania') ?>"><span class="kpi-num"><?= $stats['questions'] ?></span><span class="kpi-lbl">pytań zatwierdzonych</span></a>
  <a class="kpi" href="<?= url('admin/pytania') ?>"><span class="kpi-num"><?= $stats['with_images'] ?></span><span class="kpi-lbl">pytań ze zdjęciami</span></a>
</div>

<div class="cols">
  <section class="box">
    <h2><?= ico('layers') ?>Etapy</h2>
    <?php if (!$stages): ?>
      <div class="empty"><p>Nie ma jeszcze etapów. Utwórz I etap (test online), finał i test próbny.</p><?php if (is_admin()): ?><a class="btn primary" href="<?= url('admin/etap') ?>"><?= ico('plus') ?>Utwórz etap</a><?php endif; ?></div>
    <?php endif; ?>
    <ul class="stage-rows">
      <?php foreach ($stages as $s): ?>
        <li class="state-<?= h($s['state']) ?>">
          <span class="led" aria-hidden="true"></span>
          <div>
            <b><?= h($s['name']) ?></b>
            <span class="small"><?= $s['opens_at'] ? fmt_dt((int)$s['opens_at']) . ($s['closes_at'] ? '–' . date('H:i', (int)$s['closes_at']) : '') : 'bez terminu' ?>, <?= plural($s['n_questions'], 'pytanie', 'pytania', 'pytań') ?></span>
          </div>
          <span class="pill"><?= h(STAGE_STATE[$s['state']]) ?></span>
          <span class="small nums"><?= $s['n_running'] ? '<b>' . $s['n_running'] . '</b> w trakcie, ' : '' ?><?= $s['n_done'] ?> zakończonych</span>
          <span class="row-act">
            <a href="<?= url('admin/monitor', ['etap' => $s['id']]) ?>" title="Monitor"><?= ico('monitor') ?></a>
            <a href="<?= url('admin/wyniki', ['etap' => $s['id']]) ?>" title="Wyniki"><?= ico('trophy') ?></a>
          </span>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
  <section class="box">
    <h2><?= ico('check') ?>Lista przygotowań</h2>
    <ul class="checklist">
      <?php foreach ($checks as [$ok, $label, $value, $href]): ?>
        <li class="<?= $ok ? 'ok' : 'todo' ?>"><span class="mark"><?= ico($ok ? 'check' : 'alert') ?></span><a href="<?= $href ?>"><?= h($label) ?></a><span class="small"><?= h($value) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <p class="small">Dzień przed I etapem: zaloguj się kontem testowej drużyny i przejdź test próbny, żeby sprawdzić, czy wszystko działa na serwerze szkoły.</p>
  </section>
</div>
