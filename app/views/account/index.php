<?php
/** @var array $user */
/** @var array $plans */
/** @var array $clocks */
/** @var array $flash */
?>
<section class="section"><div class="container">
    <h1 class="page-title">Your account</h1>
    <p class="page-lead"><?= e($user['name'] ?? '') ?> · <?= e($user['email'] ?? '') ?> · role: <?= e($user['role'] ?? 'user') ?></p>
    <?php foreach (($flash ?? []) as $t => $m): ?><div class="alert alert-<?= e($t === 'error' ? 'danger' : $t) ?>"><?= e((string) $m) ?></div><?php endforeach; ?>

    <div class="account-grid">
        <div class="card">
            <h2 class="section-title">Saved clocks</h2>
            <?php if ($clocks !== []): ?>
                <ul class="plain-list">
                    <?php foreach ($clocks as $clock): ?>
                        <li><strong><?= e($clock['label']) ?></strong> — <span class="mono"><?= e(implode(', ', json_decode((string) $clock['cities_json'], true) ?: [])) ?></span>
                        (<?= !empty($clock['display_format_12h']) ? '12-hour' : '24-hour' ?>)</li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="empty-note">No saved clock list yet. Your current home-page cities live in this browser; save them here to sync:</p>
            <?php endif; ?>
            <form method="post" action="<?= base_url('account/clocks') ?>" class="auth-form">
                <?= csrf_field() ?>
                <div class="form-row"><label class="form-label" for="acc-cities">City slugs (comma-separated)</label>
                    <input type="text" id="acc-cities" name="cities" class="form-input mono" placeholder="tokyo,london,new-york,delhi" data-account-cities></div>
                <label class="checkbox-row"><input type="checkbox" name="format_12h" value="1" checked> 12-hour display</label>
                <button type="submit" class="btn btn-primary btn-sm">Save clocks</button>
            </form>
        </div>

        <div class="card">
            <h2 class="section-title">Saved meeting plans</h2>
            <?php if ($plans !== []): ?>
                <ul class="plain-list">
                    <?php foreach ($plans as $plan): ?>
                        <li>
                            <a href="<?= base_url('plan/' . $plan['slug']) ?>" class="mono"><?= e($plan['slug']) ?></a>
                            — <span class="mono"><?= e(implode(', ', json_decode((string) $plan['cities_json'], true) ?: [])) ?></span>
                            · <?= e($plan['hours_start']) ?>–<?= e($plan['hours_end']) ?>
                            <form method="post" action="<?= base_url('account/plans/delete') ?>" class="inline-form">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $plan['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-ghost" data-confirm="Delete this plan?">Delete</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="empty-note">No saved plans yet. <a href="<?= base_url('plan') ?>">Build one in the planner</a> and hit “Save &amp; get share link”.</p>
            <?php endif; ?>
        </div>
    </div>
</div></section>
