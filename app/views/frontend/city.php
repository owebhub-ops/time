<?php
/** @var array $city */
/** @var array $snap */
/** @var string $flag */
/** @var string $offsetLabel */
/** @var array|null $nextDst */
/** @var array $dstSchedule */
/** @var bool $observesDst */
/** @var array $sun */
/** @var array $popular */
/** @var array $nowConversions */
/** @var array $sameTz */
/** @var array $holidays */
?>
<nav class="breadcrumb container" aria-label="Breadcrumb">
    <a href="<?= base_url('/') ?>">Home</a> <span aria-hidden="true">›</span>
    <a href="<?= base_url('cities') ?>">Cities</a> <span aria-hidden="true">›</span>
    <span aria-current="page"><?= e($city['name']) ?></span>
</nav>

<section class="page-hero city-hero">
    <div class="container">
        <p class="eyebrow"><span aria-hidden="true"><?= e($flag) ?></span> <?= e($city['country_name']) ?></p>
        <h1 class="page-title">Time in <?= e($city['name']) ?></h1>
        <p class="live-city-time mono" data-city-live data-iana="<?= e($city['iana_timezone']) ?>">
            <?= e($snap['time_12h']) ?> <span class="city-abbr"><?= e($snap['abbreviation']) ?></span>
        </p>
        <p class="city-date" data-city-date><?= e($snap['weekday']) ?>, <?= e($snap['date']) ?> · <span data-city-offset><?= e($offsetLabel) ?></span></p>
        <p class="sr-only" aria-live="polite" data-clock-announce></p>
        <div class="hero-actions">
            <a class="btn btn-primary" href="<?= base_url('convert') ?>">Convert from <?= e($city['name']) ?></a>
            <a class="btn btn-ghost" href="<?= base_url('plan?cities=' . $city['slug'] . ',london,new-york') ?>">Plan around <?= e($city['name']) ?></a>
        </div>
    </div>
</section>

<section class="section city-section">
    <div class="container city-grid">
        <div class="card city-facts">
            <h2 class="section-title">Timezone facts</h2>
            <dl class="fact-list">
                <div><dt>IANA timezone</dt><dd class="mono"><a href="<?= base_url('timezone/' . $city['iana_timezone']) ?>"><?= e($city['iana_timezone']) ?></a></dd></div>
                <div><dt>Abbreviation now</dt><dd class="mono"><?= e($snap['abbreviation']) ?></dd></div>
                <div><dt>UTC offset now</dt><dd class="mono"><?= e($offsetLabel) ?> (UTC<?= e($snap['offset']) ?>)</dd></div>
                <div><dt>Observes DST</dt><dd><?= $observesDst ? 'Yes' : 'No' ?><?= $snap['is_dst'] ? ' — DST is in effect now' : '' ?></dd></div>
                <?php if ($nextDst !== null): ?>
                    <div><dt>Next DST change</dt><dd><span class="mono"><?= e($nextDst['at']) ?></span> — <?= e($nextDst['label']) ?> (UTC<?= e(\App\Services\TimezoneService::formatOffset($nextDst['offset_before'])) ?> → UTC<?= e(\App\Services\TimezoneService::formatOffset($nextDst['offset_after'])) ?>)</dd></div>
                <?php endif; ?>
                <div><dt>Sunrise / sunset</dt><dd class="mono"><?= e($sun['sunrise'] ?? '—') ?> / <?= e($sun['sunset'] ?? '—') ?> <span class="fact-note">(approx., <?= e($sun['note'] ?? 'Approximate') ?>)</span></dd></div>
                <?php if ($city['latitude'] !== null): ?>
                    <div><dt>Coordinates</dt><dd class="mono"><?= e((string) $city['latitude']) ?>, <?= e((string) $city['longitude']) ?></dd></div>
                <?php endif; ?>
            </dl>
            <?php if ($holidays !== []): ?>
                <h3 class="fact-subhead">Upcoming holidays</h3>
                <ul class="holiday-list">
                    <?php foreach ($holidays as $h): ?><li><span class="mono"><?= e($h['holiday_date']) ?></span> — <?= e($h['name']) ?></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="card city-conversions">
            <h2 class="section-title"><?= e($city['name']) ?> vs the world (right now)</h2>
            <div class="result-rows">
                <?php foreach ($nowConversions as $row): ?>
                    <article class="result-row">
                        <div class="result-main"><span class="result-tz mono"><?= e($row['iana']) ?></span>
                        <span class="result-time mono"><?= e($row['time_12h']) ?> <?= e($row['abbreviation']) ?></span>
                        <?php if (!empty($row['day_label'])): ?><span class="day-label"><?= e($row['day_label']) ?></span><?php endif; ?></div>
                        <div class="result-meta"><?= e($row['weekday']) ?>, <?= e($row['date']) ?> · UTC<?= e($row['offset']) ?></div>
                    </article>
                <?php endforeach; ?>
            </div>

            <h3 class="fact-subhead">Popular: 09:00 in <?= e($city['name']) ?> is…</h3>
            <ul class="popular-list">
                <?php foreach ($popular as $p): ?>
                    <li><a href="<?= base_url('city/' . $p['city']['slug']) ?>"><?= e($p['city']['name']) ?></a>:
                        <span class="mono"><?= e($p['result']['time_12h']) ?> <?= e($p['result']['abbreviation']) ?><?= !empty($p['result']['day_label']) ? ' ' . e($p['result']['day_label']) : '' ?></span></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <div class="container">
        <div class="card mini-converter" data-city-converter>
            <h2 class="section-title">Quick converter</h2>
            <p class="form-note"><?= e($city['name']) ?> time → anywhere else, computed in your browser with Intl.</p>
            <div class="city-converter-row">
                <input type="datetime-local" class="form-input mono" data-city-local value="<?= e(date('Y-m-d\TH:i')) ?>">
                <select class="form-input" data-city-target aria-label="Target city">
                    <?php foreach (($popular ?? []) as $p): ?>
                        <option value="<?= e($p['city']['iana_timezone']) ?>"><?= e($p['city']['name']) ?> (<?= e($p['city']['iana_timezone']) ?>)</option>
                    <?php endforeach; ?>
                    <option value="UTC">UTC</option>
                </select>
                <button type="button" class="btn btn-primary" data-city-convert>Convert</button>
            </div>
            <p class="mono city-convert-result" data-city-result aria-live="polite"></p>
        </div>

        <?php if ($sameTz !== []): ?>
            <h2 class="section-title-lg">Also in <?= e($city['iana_timezone']) ?></h2>
            <div class="city-chip-row">
                <?php foreach ($sameTz as $c): ?>
                    <a class="city-chip" href="<?= base_url('city/' . $c['slug']) ?>"><?= e($c['name']) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section section-alt">
    <div class="container faq-narrow">
        <h2 class="section-title-lg text-center">FAQ</h2>
        <details class="faq-item"><summary class="faq-q">What timezone is <?= e($city['name']) ?> in?</summary><div class="faq-a"><p><?= e($city['name']) ?> uses <span class="mono"><?= e($city['iana_timezone']) ?></span>, currently <?= e($snap['abbreviation']) ?> (UTC<?= e($snap['offset']) ?>).</p></div></details>
        <details class="faq-item"><summary class="faq-q">Does <?= e($city['name']) ?> observe DST?</summary><div class="faq-a"><p><?= $observesDst ? 'Yes' . ($nextDst !== null ? ' — next change ' . e($nextDst['at']) . ': ' . e($nextDst['label']) . '.' : '.') : 'No.' ?></p></div></details>
        <details class="faq-item"><summary class="faq-q">What time is it in <?= e($city['name']) ?> right now?</summary><div class="faq-a"><p>Local time above updates live; at page load it was <?= e($snap['time_12h']) ?> <?= e($snap['abbreviation']) ?> on <?= e($snap['weekday']) ?>.</p></div></details>
    </div>
</section>
