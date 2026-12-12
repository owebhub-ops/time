<?php /** Compact topbar for the admin shell (included by layout-admin.php). */ ?>
<header class="admin-topbar">
    <span class="admin-topbar-title"><?= e($pageTitle ?? 'Admin') ?></span>
    <span class="admin-topbar-actions">
        <a href="<?= base_url('/') ?>">View site</a>
        <form method="post" action="<?= base_url('logout') ?>" class="inline-form">
            <?= csrf_field() ?>
            <button type="submit">Log out</button>
        </form>
    </span>
</header>
