<?php
/** @var array $cities */
/** @var int $count */
use App\Helpers\TimeHelper;
?>
<section class="page-hero">
    <div class="container">
        <p class="eyebrow">Directory</p>
        <h1 class="page-title">Cities by timezone</h1>
        <p class="page-lead"><?= (int) $count ?> cities with live local time, IANA timezone and UTC offset. Click any city for DST schedule, sun times and popular conversions.</p>
        <form method="get" action="<?= base_url('search') ?>" class="search-wrap" role="search">
            <span class="search-icon" aria-hidden="true"><i class="fa-solid fa-magnifying-glass"></i></span>
            <input type="search" name="q" class="search-input" placeholder="Filter — e.g. tok, india, asia…" aria-label="Filter cities">
        </form>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="directory-grid">
            <?php foreach ($cities as $c): ?>
                <a class="directory-card" href="<?= base_url('city/' . $c['slug']) ?>" data-city-card data-search="<?= e(strtolower($c['name'] . ' ' . $c['country_name'] . ' ' . $c['iana_timezone'] . ' ' . $c['slug'])) ?>">
                    <span class="directory-flag" aria-hidden="true"><?= e(TimeHelper::flag($c['country_code'])) ?></span>
                    <span class="directory-name"><?= e($c['name']) ?></span>
                    <span class="directory-country"><?= e($c['country_name']) ?></span>
                    <span class="directory-tz mono" data-directory-time data-iana="<?= e($c['iana_timezone']) ?>">—</span>
                </a>
            <?php endforeach; ?>
        </div>
        <p class="empty-note" data-directory-empty hidden>No cities match that filter.</p>
    </div>
</section>
