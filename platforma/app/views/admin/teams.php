<?php $title = 'Drużyny'; ?>
<div class="page-head">
  <div>
    <h1>Drużyny</h1>
    <p><?= plural(count($teams), 'drużyna', 'drużyny', 'drużyn') ?> z <?= plural($schools, 'szkoły', 'szkół', 'szkół') ?>. Każda drużyna to dwóch uczniów i jedno konto.</p>
  </div>
  <div class="btns">
    <a class="btn line" href="<?= url('admin/druzyny/eksport') ?>"><?= ico('download') ?>Eksport CSV</a>
    <?php if (is_admin()): ?>
      <a class="btn line" href="<?= url('admin/druzyny/import') ?>"><?= ico('upload') ?>Import z formularza</a>
      <a class="btn cta" href="<?= url('admin/druzyna') ?>"><?= ico('plus') ?>Dodaj drużynę</a>
    <?php endif; ?>
  </div>
</div>

<?php if (is_admin() && $noPass): ?>
  <form method="post" action="<?= url('admin/druzyny/hasla') ?>" class="callout">
    <?= csrf_field() ?><input type="hidden" name="scope" value="missing">
    <?= ico('key') ?><p><b><?= plural($noPass, 'drużyna nie ma', 'drużyny nie mają', 'drużyn nie ma') ?> jeszcze hasła.</b> Wygeneruj hasła i wydrukuj karty albo pobierz plik do wysłania opiekunom.</p>
    <button class="btn cta" type="submit"><?= ico('key') ?>Wygeneruj brakujące hasła</button>
  </form>
<?php endif; ?>

<form class="filters" method="get" action="./">
  <input type="hidden" name="r" value="admin/druzyny">
  <label class="search"><?= ico('search') ?><input type="search" name="szukaj" value="<?= h($search) ?>" placeholder="Szukaj: szkoła, miejscowość, uczeń, login" aria-label="Szukaj drużyny"></label>
  <button class="btn line" type="submit">Szukaj</button>
</form>

<?php if (!$teams): ?>
  <div class="empty"><?= ico('users') ?><p>Nie ma jeszcze drużyn. Zaimportuj zgłoszenia z formularza (plik CSV z Google Forms) albo dodaj drużynę ręcznie.</p></div>
<?php else: ?>
<form method="post" action="<?= url('admin/druzyny/hasla') ?>" id="teams-form">
  <?= csrf_field() ?>
  <div class="table-wrap">
  <table class="tbl teams-tbl">
    <thead><tr>
      <?php if (is_admin()): ?><th class="cb"><input type="checkbox" data-check-all="ids[]" aria-label="Zaznacz wszystkie"></th><?php endif; ?>
      <th>Drużyna</th><th>Uczniowie</th><th>Opiekun</th><th>Login</th><th>Zgody</th><th>Testy</th>
    </tr></thead>
    <tbody>
      <?php foreach ($teams as $t): ?>
        <tr class="<?= $t['active'] ? '' : 'inactive' ?>">
          <?php if (is_admin()): ?><td class="cb"><input type="checkbox" name="ids[]" value="<?= (int)$t['id'] ?>" aria-label="Zaznacz <?= h($t['name']) ?>"></td><?php endif; ?>
          <td><?php if (is_admin()): ?><a href="<?= url('admin/druzyna', ['id' => $t['id']]) ?>"><b><?= h($t['name']) ?></b></a><?php else: ?><b><?= h($t['name']) ?></b><?php endif; ?><span class="sub"><?= h($t['school']) ?><?= $t['city'] ? ', ' . h($t['city']) : '' ?></span></td>
          <td><?= h($t['member1']) ?><span class="sub"><?= h($t['member2']) ?></span></td>
          <td><?= h($t['guardian_name']) ?><span class="sub"><?= h($t['guardian_email']) ?></span></td>
          <td><code><?= h($t['login']) ?></code><span class="sub"><?= $t['password_hash'] ? ($t['last_login_at'] ? 'logowanie ' . fmt_dt((int)$t['last_login_at']) : 'ma hasło') : '<b class="warn-txt">brak hasła</b>' ?></span></td>
          <td><?= $t['consent'] ? '<span class="yes">' . ico('check') . 'tak</span>' : '<span class="no">nie</span>' ?></td>
          <td class="small"><?php foreach ($att[(int)$t['id']] ?? [] as $a): ?><span class="pill <?= $a['finished_at'] ? '' : 'live' ?>"><?= h($a['name']) ?></span><?php endforeach; ?><?= !$t['active'] ? '<span class="pill">wyłączona</span>' : '' ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php if (is_admin()): ?>
  <div class="form-bar sticky-bar">
    <span>Zaznaczone: <b data-count-checked="ids[]">0</b></span>
    <button class="btn primary" type="submit" data-confirm="Wygenerować nowe hasła dla zaznaczonych drużyn? Dotychczasowe hasła przestaną działać."><?= ico('key') ?>Nowe hasła i karty do druku</button>
  </div>
  <?php endif; ?>
</form>
<?php endif; ?>
