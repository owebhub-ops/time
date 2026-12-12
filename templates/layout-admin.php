<?php
/** @var string $content */
/** @var string|null $title */
$pageTitle = isset($title) && $title !== '' ? $title : 'Admin';
$flashBag = \App\Helpers\Session::getFlash();
?>
<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle) ?> — <?= e(config('app.name', 'OWH Time')) ?></title>
    <meta name="robots" content="noindex,nofollow">
    <link rel="stylesheet" href="<?= asset_url('css/app.css') ?>?v=2026-12-12-time1">
    <link rel="stylesheet" href="<?= asset_url('css/admin.css') ?>?v=2026-12-12-time1">
    <link rel="stylesheet" href="<?= asset_url('css/time.css') ?>?v=2026-12-12-time1">
</head>
<body class="admin-body">
<div class="admin-wrapper">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="admin-main">
        <?php require __DIR__ . '/navbar.php'; ?>
        <div class="admin-content">
            <?php foreach ($flashBag as $type => $msg): ?>
                <div class="alert alert-<?= e($type === 'error' ? 'danger' : $type) ?>"><?= e((string) $msg) ?></div>
            <?php endforeach; ?>
            <?= $content ?>
        </div>
    </div>
</div>
<script src="<?= asset_url('js/app.js') ?>?v=2026-12-12-time1" defer></script>
<script src="<?= asset_url('js/time-app.js') ?>?v=2026-12-12-time1" defer></script>
</body>
</html>
