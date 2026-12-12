<?php /** @var array $counts */ /** @var array|null $user */ ?>
<h1>Admin dashboard</h1>
<p class="admin-sub">Signed in as <?= e($user['name'] ?? $user['email'] ?? 'admin') ?></p>
<div class="widget-grid">
    <?php foreach (($counts ?? []) as $label => $value): ?>
        <div class="widget-card"><span class="widget-num mono"><?= $value === null ? '—' : number_format((int) $value) ?></span><span class="widget-label"><?= e(ucwords(str_replace('_', ' ', (string) $label))) ?></span></div>
    <?php endforeach; ?>
</div>
<div class="admin-actions">
    <a class="btn btn-primary btn-sm" href="<?= base_url('admin/cities') ?>">Manage cities</a>
    <a class="btn btn-ghost btn-sm" href="<?= base_url('admin/timezones') ?>">Timezones</a>
    <a class="btn btn-ghost btn-sm" href="<?= base_url('admin/analytics') ?>">Analytics</a>
    <form method="post" action="<?= base_url('admin/cache/clear') ?>" class="inline-form">
        <?= csrf_field() ?><button type="submit" class="btn btn-ghost btn-sm">Clear caches</button>
    </form>
</div>
<p class="form-note">City edits take effect immediately (cache is cleared on save) and also update the fallback dataset only after re-running <span class="mono">php database/seeders/generate_seeds.php</span> + re-import.</p>
