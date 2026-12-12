<?php /** Admin sidebar (included by layout-admin.php). */ ?>
<aside class="admin-sidebar">
    <a class="sidebar-brand" href="<?= base_url('admin') ?>"><?= e(config('app.name', 'OWH Time')) ?> Admin</a>
    <nav class="sidebar-nav" aria-label="Admin">
        <div class="nav-section">Overview</div>
        <a class="nav-link" href="<?= base_url('admin') ?>">Dashboard</a>
        <a class="nav-link" href="<?= base_url('admin/analytics') ?>">Analytics</a>
        <div class="nav-section">Directory</div>
        <a class="nav-link" href="<?= base_url('admin/cities') ?>">Cities</a>
        <a class="nav-link" href="<?= base_url('admin/timezones') ?>">Timezones</a>
        <div class="nav-section">Site</div>
        <a class="nav-link" href="<?= base_url('/') ?>">World Clock</a>
        <a class="nav-link" href="<?= base_url('plan') ?>">Meeting Planner</a>
        <a class="nav-link" href="<?= base_url('account') ?>">My account</a>
    </nav>
</aside>
