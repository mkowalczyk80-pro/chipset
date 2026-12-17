<?php /** Układ ekranu testu: bez menu, żeby nic nie rozpraszało. */ ?><!DOCTYPE html>
<html lang="pl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="csrf" content="<?= h(csrf_token()) ?>">
<title><?= h(($title ?? 'Test') . ' – Chipset') ?></title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= asset('app.css') ?>">
<script src="<?= asset('app.js') ?>" defer></script>
<script src="<?= asset('test.js') ?>" defer></script>
</head>
<body class="testing">
<?= $content ?>
</body>
</html>
