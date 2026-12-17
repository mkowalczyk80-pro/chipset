<?php $title = $t['id'] ? $t['name'] : 'Nowa drużyna'; ?>
<div class="page-head">
  <div>
    <p class="crumbs"><a href="<?= url('admin/druzyny') ?>"><?= ico('left') ?>Drużyny</a></p>
    <h1><?= $t['id'] ? h($t['name']) : 'Nowa drużyna' ?></h1>
  </div>
  <?php if ($t['id']): ?>
  <form method="post" action="<?= url('admin/druzyny/hasla') ?>" class="btns">
    <?= csrf_field() ?><input type="hidden" name="ids[]" value="<?= (int)$t['id'] ?>">
    <button class="btn line" type="submit" data-confirm="Wygenerować nowe hasło? Obecne przestanie działać, a drużyna zostanie wylogowana."><?= ico('key') ?>Nowe hasło i karta</button>
  </form>
  <?php endif; ?>
</div>
<?php foreach ($errors as $e): ?><div class="flash error" role="alert"><?= ico('alert') ?><p><?= h($e) ?></p></div><?php endforeach; ?>
<form method="post" action="<?= url('admin/druzyna', $t['id'] ? ['id' => $t['id']] : []) ?>" class="form">
  <?= csrf_field() ?>
  <div class="cols">
    <section class="box">
      <h2 class="box-title">Drużyna</h2>
      <label class="field"><span>Szkoła</span><input name="school" value="<?= h($t['school']) ?>" required placeholder="Np. Szkoła Podstawowa nr 5 im. …"></label>
      <div class="two">
        <label class="field"><span>Miejscowość</span><input name="city" value="<?= h($t['city']) ?>"></label>
        <label class="field"><span>Login <small>(puste = nadamy automatycznie)</small></span><input name="login" value="<?= h($t['login']) ?>" autocapitalize="none" spellcheck="false"></label>
      </div>
      <label class="field"><span>Nazwa drużyny <small>(puste = „Grupa N – szkoła”)</small></span><input name="name" value="<?= h($t['name']) ?>"></label>
      <div class="two">
        <label class="field"><span>Uczeń 1</span><input name="member1" value="<?= h($t['member1']) ?>"></label>
        <label class="field"><span>Uczeń 2</span><input name="member2" value="<?= h($t['member2']) ?>"></label>
      </div>
    </section>
    <section class="box">
      <h2 class="box-title">Opiekun</h2>
      <label class="field"><span>Imię i nazwisko</span><input name="guardian_name" value="<?= h($t['guardian_name']) ?>"></label>
      <div class="two">
        <label class="field"><span>E-mail</span><input type="email" name="guardian_email" value="<?= h($t['guardian_email']) ?>"></label>
        <label class="field"><span>Telefon</span><input name="guardian_phone" value="<?= h($t['guardian_phone']) ?>"></label>
      </div>
      <label class="check"><input type="checkbox" name="consent" value="1"<?= $t['consent'] ? ' checked' : '' ?>><span>Opiekun potwierdził zgody rodziców (załącznik nr 1)</span></label>
      <label class="check"><input type="checkbox" name="active" value="1"<?= $t['active'] ? ' checked' : '' ?>><span>Drużyna aktywna (może się logować)</span></label>
      <label class="field"><span>Notatki komisji</span><textarea name="notes" rows="3"><?= h($t['notes']) ?></textarea></label>
    </section>
  </div>
  <div class="form-bar"><button class="btn cta" type="submit"><?= ico('check') ?>Zapisz drużynę</button></div>
</form>
<?php if ($attempts): ?>
  <section class="box">
    <h2 class="box-title">Podejścia do testów</h2>
    <table class="tbl compact">
      <thead><tr><th>Etap</th><th>Start</th><th>Koniec</th><th class="num">Punkty</th><th>Dziennik</th><th></th></tr></thead>
      <tbody><?php foreach ($attempts as $a): ?>
        <tr><td><?= h($a['stage_name']) ?></td><td><?= fmt_dt((int)$a['started_at'], true) ?></td><td><?= $a['finished_at'] ? fmt_dt((int)$a['finished_at'], true) : '<span class="pill live">w trakcie</span>' ?></td><td class="num"><?= pts($a['score']) ?></td><td><?= (int)$a['events_count'] ?></td><td><a href="<?= url('admin/podejscie', ['id' => $a['id']]) ?>">Przegląd pracy</a></td></tr>
      <?php endforeach; ?></tbody>
    </table>
  </section>
<?php endif; ?>
<?php if ($t['id']): ?>
  <form method="post" action="<?= url('admin/druzyna', ['id' => $t['id']]) ?>" class="danger-zone">
    <?= csrf_field() ?><input type="hidden" name="action" value="delete">
    <button class="btn line danger sm" data-confirm="Usunąć drużynę „<?= h($t['name']) ?>”? Jeśli rozwiązywała test, zostanie tylko wyłączona."><?= ico('trash') ?>Usuń drużynę</button>
  </form>
<?php endif; ?>
