<?php
/** @var array|null $info */
/** @var array|null $snap */
/** @var array $cities */
/** @var array $allRegions */
use App\Services\TimezoneService;
?>
<nav class="breadcrumb container" aria-label="Breadcrumb">
    <a href="<?= base_url('/') ?>">Home</a> <span aria-hidden="true">›</span>
    <a href="<?= base_url('cities') ?>">Timezones</a> <span aria-hidden="true">›</span>
    <span aria-current="page"><?= e($info['iana_name'] ?? 'Unknown') ?></span>
</nav>

<?php if ($info === null): ?>
<section class="section"><div class="container">
    <h1 class="page-title">Timezone not recognised</h1>
    <p class="page-lead">Only IANA identifiers from PHP’s tz database are accepted (e.g. <span class="mono">Asia/Tokyo</span>). Browse <a href="<?= base_url('cities') ?>">cities</a> or <a href="<?= base_url('search') ?>">search</a>.</p>
</div></section>
<?php else: ?>
<section class="page-hero">
    <div class="container">
        <p class="eyebrow">IANA timezone · <?= e($info['region']) ?></p>
        <h1 class="page-title mono"><?= e($info['iana_name']) ?></h1>
        <p class="live-city-time mono" data-city-live data-iana="<?= e($info['iana_name']) ?>"><?= e($snap['time_12h']) ?> <span class="city-abbr"><?= e($snap['abbreviation']) ?></span></p>
        <p class="city-date"><?= e($snap['weekday']) ?>, <?= e($snap['date']) ?> · UTC<?= e($snap['offset']) ?><?= $snap['is_dst'] ? ' · DST in effect' : '' ?></p>
        <p class="sr-only" aria-live="polite" data-clock-announce></p>
    </div>
</section>

<section class="section city-section">
    <div class="container city-grid">
        <div class="card city-facts">
            <h2 class="section-title">Facts</h2>
            <dl class="fact-list">
                <div><dt>Abbreviation now</dt><dd class="mono"><?= e($snap['abbreviation']) ?></dd></div>
                <div><dt>UTC offset now</dt><dd class="mono">UTC<?= e($snap['offset']) ?></dd></div>
                <div><dt>Observes DST</dt><dd><?= $info['observes_dst'] ? 'Yes' : 'No' ?></dd></div>
                <?php foreach (($info['dst_schedule'] ?? []) as $change): ?>
                    <div><dt><?= e($change['label']) ?></dt><dd class="mono"><?= e($change['at']) ?> (UTC<?= e(TimezoneService::formatOffset($change['offset_before'])) ?> → UTC<?= e(TimezoneService::formatOffset($change['offset_after'])) ?>)</dd></div>
                <?php endforeach; ?>
                <?php if (($info['dst_schedule'] ?? []) === []): ?>
                    <div><dt>Next DST change</dt><dd>None scheduled — this zone has fixed offset rules.</dd></div>
                <?php endif; ?>
            </dl>
        </div>
        <div class="card">
            <h2 class="section-title">Cities in this timezone</h2>
            <?php if ($cities !== []): ?>
                <ul class="popular-list">
                    <?php foreach ($cities as $c): ?><li><a href="<?= base_url('city/' . $c['slug']) ?>"><?= e($c['name']) ?></a> <span class="fact-note">(<?= e($c['country_name']) ?>)</span></li><?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="empty-note">No seeded city uses this zone yet — it is still a valid IANA identifier for conversions.</p>
            <?php endif; ?>
            <p class="form-note">Regions: <?= e(implode(', ', $allRegions)) ?></p>
        </div>
    </div>
</section>
<?php endif; ?>
