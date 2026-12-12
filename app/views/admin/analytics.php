<?php /** @var array $topConversions */ /** @var array $topPlans */ ?>
<h1>Analytics</h1>
<p class="admin-sub">Anonymized events only (IP is HMAC-hashed with APP_KEY). Empty until conversions/plans run against a database.</p>
<div class="account-grid">
    <div class="card">
        <h2 class="section-title">Top source timezones</h2>
        <?php if ($topConversions !== []): ?>
            <ol class="plain-list">
                <?php foreach ($topConversions as $r): ?><li><span class="mono"><?= e($r['from_iana']) ?></span> — <?= (int) $r['c'] ?></li><?php endforeach; ?>
            </ol>
        <?php else: ?><p class="empty-note">No conversion events yet.</p><?php endif; ?>
    </div>
    <div class="card">
        <h2 class="section-title">Top plan city sets</h2>
        <?php if ($topPlans !== []): ?>
            <ol class="plain-list">
                <?php foreach ($topPlans as $r): ?><li><span class="mono"><?= e(implode(', ', json_decode((string) $r['cities_json'], true) ?: [])) ?></span> — <?= (int) $r['c'] ?></li><?php endforeach; ?>
            </ol>
        <?php else: ?><p class="empty-note">No plan events yet.</p><?php endif; ?>
    </div>
</div>
