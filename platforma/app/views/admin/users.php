<?php $title = 'Komisja'; ?>
<div class="page-head">
  <div>
    <h1>Konta komisji</h1>
    <p>Administrator ustawia etapy, drużyny i publikuje wyniki. Komisja przygotowuje pytania, prowadzi monitor, wpisuje punkty za zadania praktyczne i przegląda prace.</p>
  </div>
</div>
<?php foreach ($errors as $e): ?><div class="flash error" role="alert"><?= ico('alert') ?><p><?= h($e) ?></p></div><?php endforeach; ?>
<div class="cols">
  <section class="box">
    <table class="tbl compact">
      <thead><tr><th>Osoba</th><th>Rola</th><th>Ostatnie logowanie</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr class="<?= $u['active'] ? '' : 'inactive' ?>">
            <td><b><?= h($u['name']) ?></b><span class="sub"><?= h($u['login']) ?><?= $u['email'] ? ', ' . h($u['email']) : '' ?></span></td>
            <td><?= h(role_name($u['role'])) ?><?= $u['active'] ? '' : ' <span class="pill">wyłączone</span>' ?></td>
            <td class="small"><?= fmt_dt($u['last_login_at'] ? (int)$u['last_login_at'] : null) ?></td>
            <td class="row-act">
              <form method="post" action="<?= url('admin/uzytkownicy') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn-icon" name="action" value="reset" title="Nowe hasło" data-confirm="Wygenerować nowe hasło dla <?= h($u['name']) ?>?"><?= ico('key') ?></button><button class="btn-icon" name="action" value="toggle" title="<?= $u['active'] ? 'Wyłącz konto' : 'Włącz konto' ?>"><?= ico($u['active'] ? 'x' : 'check') ?></button></form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <form method="post" action="<?= url('admin/uzytkownicy') ?>" class="box form">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <h2 class="box-title"><?= ico('plus') ?>Nowe konto</h2>
    <label class="field"><span>Imię i nazwisko</span><input name="name" required></label>
    <div class="two">
      <label class="field"><span>Login</span><input name="login" required autocapitalize="none" spellcheck="false"></label>
      <label class="field"><span>E-mail <small>(opcjonalnie)</small></span><input type="email" name="email"></label>
    </div>
    <div class="two">
      <label class="field"><span>Hasło startowe (min. 10 znaków)</span><input name="password" required minlength="10" autocomplete="new-password"></label>
      <label class="field"><span>Rola</span><select name="role"><option value="komisja">Komisja konkursowa</option><option value="admin">Administrator</option></select></label>
    </div>
    <button class="btn primary" type="submit"><?= ico('plus') ?>Dodaj konto</button>
  </form>
</div>
