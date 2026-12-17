<?php $title = 'Etapy'; ?>
<div class="page-head">
  <div>
    <h1>Etapy konkursu</h1>
    <p>Każdy etap to osobny test z własnym oknem czasowym, kodem dostępu i zestawem pytań. Test próbny pozwala drużynom sprawdzić platformę przed I etapem.</p>
  </div>
  <?php if (is_admin()): ?><div class="btns"><a class="btn cta" href="<?= url('admin/etap') ?>"><?= ico('plus') ?>Nowy etap</a></div><?php endif; ?>
</div>
<?php if (!$stages): ?>
  <div class="empty"><?= ico('layers') ?><p>Nie ma jeszcze etapów. Typowy zestaw: test próbny, I etap online (3 marca, 10:00–15:00, 30 min) i finał, część I (test 30 min) z zadaniami praktycznymi.</p></div>
<?php endif; ?>
<div class="stage-grid">
<?php foreach ($stages as $s): ?>
  <article class="stage-tile state-<?= h($s['state']) ?>">
    <header>
      <span class="led" aria-hidden="true"></span>
      <h2><?= h($s['name']) ?></h2>
      <span class="pill"><?= $s['kind'] === 'practice' ? 'Test próbny' : h(STAGE_STATE[$s['state']]) ?></span>
    </header>
    <dl class="mini-facts">
      <div><dt>Okno startu</dt><dd><?= $s['opens_at'] ? fmt_dt((int)$s['opens_at']) : 'od razu' ?><?= $s['closes_at'] ? ' – ' . fmt_dt((int)$s['closes_at']) : '' ?></dd></div>
      <div><dt>Czas</dt><dd><?= (int)$s['duration_min'] ?> min</dd></div>
      <div><dt>Pytania</dt><dd><?= $s['n_questions'] ?> (<?= pts($s['max_points']) ?> pkt)</dd></div>
      <div><dt>Kod dostępu</dt><dd><?= $s['access_code'] ? '<code class="code">' . h($s['access_code']) . '</code>' : 'bez kodu' ?></dd></div>
      <div><dt>Kto może pisać</dt><dd><?= $s['access'] === 'list' ? 'zakwalifikowane: ' . $s['n_teams'] : 'wszystkie drużyny (' . $s['n_teams'] . ')' ?></dd></div>
      <div><dt>Podejścia</dt><dd><?= $s['n_running'] ? $s['n_running'] . ' w trakcie, ' : '' ?><?= $s['n_done'] ?> zakończonych</dd></div>
      <?php if ($s['n_tasks']): ?><div><dt>Zadania praktyczne</dt><dd><?= $s['n_tasks'] ?></dd></div><?php endif; ?>
    </dl>
    <footer class="tile-act">
      <a class="btn line sm" href="<?= url('admin/etap/pytania', ['id' => $s['id']]) ?>"><?= ico('question') ?>Pytania</a>
      <a class="btn line sm" href="<?= url('admin/monitor', ['etap' => $s['id']]) ?>"><?= ico('monitor') ?>Monitor</a>
      <a class="btn line sm" href="<?= url('admin/wyniki', ['etap' => $s['id']]) ?>"><?= ico('trophy') ?>Wyniki</a>
      <?php if ($s['n_tasks']): ?><a class="btn line sm" href="<?= url('admin/praktyczne', ['etap' => $s['id']]) ?>"><?= ico('tools') ?>Zadania praktyczne</a><?php endif; ?>
      <?php if (is_admin()): ?><a class="btn line sm" href="<?= url('admin/etap', ['id' => $s['id']]) ?>"><?= ico('settings') ?>Ustawienia</a><?php endif; ?>
    </footer>
  </article>
<?php endforeach; ?>
</div>
