<?php /** Układ dla logowania, instalacji i publicznych wyników: zielone tło płytki. */ ?><!DOCTYPE html>
<html lang="pl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= h(($title ?? 'Logowanie') . ' – Chipset') ?></title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('app.css') ?>">
<script src="<?= asset('app.js') ?>" defer></script>
</head>
<body class="plain<?= !empty($wide) ? ' plain-wide' : '' ?>">
<main id="tresc" class="plain-main">
<?php foreach (take_flashes() as [$type, $msg]): ?>
  <div class="flash <?= h($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>"><?= ico($type === 'error' ? 'alert' : ($type === 'ok' ? 'check' : 'info')) ?><p><?= h($msg) ?></p></div>
<?php endforeach; ?>
<?= $content ?>
</main>
</body>
</html>
