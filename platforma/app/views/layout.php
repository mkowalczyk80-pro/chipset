<?php
/** Układ strony dla komisji, administratora i drużyn. Zmienne: $content, $title (opcjonalnie). */
$u = staff();
$t = team();
$route = $_GET['r'] ?? '';
$nav = [];
if ($u) {
    $nav = [
        ['admin', 'Pulpit', 'home'],
        ['admin/pytania', 'Pytania', 'question'],
        ['admin/etapy', 'Etapy', 'layers'],
        ['admin/druzyny', 'Drużyny', 'users'],
        ['admin/monitor', 'Monitor', 'monitor'],
        ['admin/wyniki', 'Wyniki', 'trophy'],
    ];
    if ($u['role'] === 'admin') {
        $nav[] = ['admin/uzytkownicy', 'Komisja', 'shield'];
    }
}
$active = function (string $r) use ($route): bool {
    if ($r === 'admin') {
        return $route === 'admin';
    }
    $groups = [
        'admin/pytania' => ['admin/pytania', 'admin/pytanie', 'admin/kategorie', 'admin/statystyki'],
        'admin/etapy' => ['admin/etapy', 'admin/etap'],
        'admin/druzyny' => ['admin/druzyny', 'admin/druzyna'],
        'admin/wyniki' => ['admin/wyniki', 'admin/praktyczne', 'admin/podejscie'],
    ];
    foreach ($groups[$r] ?? [$r] as $prefix) {
        if ($route === $prefix || str_starts_with($route, $prefix . '/')) {
            return true;
        }
    }
    return false;
};
?><!DOCTYPE html>
<html lang="pl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="csrf" content="<?= h(csrf_token()) ?>">
<title><?= h(($title ?? 'Platforma') . ' – Chipset') ?></title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('app.css') ?>">
<script src="<?= asset('app.js') ?>" defer></script>
</head>
<body class="<?= $u ? 'is-staff' : 'is-team' ?>">
<a class="skip" href="#tresc">Przejdź do treści</a>
<header class="topbar">
  <div class="topbar-in">
    <a class="brand" href="<?= url('') ?>"><?= brand_svg() ?><span><b>Chipset</b><span>Platforma konkursowa</span></span></a>
    <?php if ($nav): ?>
    <nav class="mainnav" aria-label="Menu panelu">
      <?php foreach ($nav as [$r, $label, $icon]): ?>
        <a href="<?= url($r) ?>"<?= $active($r) ? ' aria-current="page"' : '' ?>><?= ico($icon) ?><span><?= h($label) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <?php endif; ?>
    <div class="who">
      <?php if ($u): ?>
        <a class="who-name" href="<?= url('admin/konto') ?>" title="Moje konto"><?= ico('user') ?><span><?= h($u['name']) ?><small><?= h(role_name($u['role'])) ?></small></span></a>
      <?php elseif ($t): ?>
        <span class="who-name"><?= ico('users') ?><span><?= h($t['name']) ?><small><?= h($t['login']) ?></small></span></span>
      <?php endif; ?>
      <?php if ($u || $t): ?>
      <form method="post" action="<?= url('logout') ?>"><?= csrf_field() ?><button class="btn-icon" type="submit" title="Wyloguj"><?= ico('logout') ?><span class="visually-hidden">Wyloguj</span></button></form>
      <?php endif; ?>
    </div>
  </div>
</header>
<main id="tresc" class="page">
<?php foreach (take_flashes() as [$type, $msg]): ?>
  <div class="flash <?= h($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>"><?= ico($type === 'error' ? 'alert' : ($type === 'ok' ? 'check' : 'info')) ?><p><?= h($msg) ?></p></div>
<?php endforeach; ?>
<?= $content ?>
</main>
<footer class="foot">
  <span>Wojewódzki Konkurs Informatyczny Chipset, Techniczne Zakłady Naukowe w Częstochowie</span>
  <span>Kontakt: <a href="mailto:konkurs@tzn.edu.pl">konkurs@tzn.edu.pl</a></span>
</footer>
</body>
</html>
