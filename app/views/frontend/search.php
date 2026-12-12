<?php
/** @var string $q */
/** @var array $cityResults */
/** @var array $tzResults */
/** @var array $featured */
use App\Helpers\TimeHelper;
?>
<section class="page-hero">
    <div class="container">
        <h1 class="page-title">Search cities &amp; timezones</h1>
        <form method="get" action="<?= base_url('search') ?>" class="search-wrap big-search" role="search">
            <span class="search-icon" aria-hidden="true"><i class="fa-solid fa-magnifying-glass"></i></span>
            <input type="search" name="q" class="search-input" value="<?= e($q) ?>" placeholder="Tokyo, IST, Asia/Kolkata, Brazil…" aria-label="Search cities and timezones" autofocus>
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if ($q !== ''): ?>
            <h2 class="section-title">Cities matching “<?= e($q) ?>” (<?= count($cityResults) ?>)</h2>
            <?php if ($cityResults !== []): ?>
                <div class="city-chip-row">
                    <?php foreach ($cityResults as $c): ?>
                        <a class="city-chip" href="<?= base_url('city/' . $c['slug']) ?>"><span aria-hidden="true"><?= e(TimeHelper::flag($c['country_code'])) ?></span> <?= e($c['name']) ?> <span class="fact-note"><?= e($c['iana_timezone']) ?></span></a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?><p class="empty-note">No city matched. Try a country name or timezone.</p><?php endif; ?>

            <h2 class="section-title section-gap">Timezones matching “<?= e($q) ?>” (<?= count($tzResults) ?>)</h2>
            <?php if ($tzResults !== []): ?>
                <ul class="tz-result-list">
                    <?php foreach ($tzResults as $t): ?>
                        <li><a class="mono" href="<?= base_url('timezone/' . $t['iana_name']) ?>"><?= e($t['iana_name']) ?></a>
                        <span class="mono fact-note"><?= e($t['abbreviation'] ?? '') ?> · UTC<?= e($t['offset'] ?? '') ?><?= !empty($t['observes_dst']) ? ' · DST' : '' ?></span></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?><p class="empty-note">No IANA timezone matched.</p><?php endif; ?>
        <?php else: ?>
            <h2 class="section-title">Featured</h2>
            <div class="city-chip-row">
                <?php foreach ($featured as $c): ?>
                    <a class="city-chip" href="<?= base_url('city/' . $c['slug']) ?>"><span aria-hidden="true"><?= e(TimeHelper::flag($c['country_code'])) ?></span> <?= e($c['name']) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
