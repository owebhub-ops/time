<?php
/** @var array $defaultCities */
/** @var array $featuredCities */
/** @var string $serverNowUtc */
use App\Helpers\TimeHelper;
?>
<section class="hero time-hero">
    <div class="container">
        <p class="eyebrow">OWH Time</p>
        <h1 class="hero-title">Every timezone. Every meeting. <span class="gradient-text">One click.</span></h1>
        <p class="hero-sub">Live world clocks, DST-correct conversion and a meeting planner that finds business-hour overlap for distributed teams.</p>

        <div class="now-widget" aria-label="Current time">
            <div class="now-widget-item">
                <span class="now-widget-label">Your time</span>
                <span class="mono now-local" data-now-local>—</span>
                <span class="now-widget-sub" data-now-local-tz>detecting…</span>
            </div>
            <div class="now-widget-item">
                <span class="now-widget-label">UTC</span>
                <span class="mono now-utc" data-now-utc><?= e($serverNowUtc) ?></span>
                <span class="now-widget-sub">server-synced</span>
            </div>
        </div>
        <p class="sr-only" aria-live="polite" data-clock-announce></p>

        <div class="hero-actions">
            <a class="btn btn-primary" href="<?= base_url('convert') ?>"><i class="fa-solid fa-right-left" aria-hidden="true"></i> Convert a time</a>
            <a class="btn btn-ghost" href="<?= base_url('plan') ?>"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Plan a meeting</a>
        </div>
    </div>
</section>

<section class="section time-section" id="clocks">
    <div class="container">
        <div class="section-head">
            <h2 class="section-title">World clock</h2>
            <div class="clock-controls" role="group" aria-label="Clock display options">
                <button type="button" class="btn btn-sm btn-ghost" data-toggle-12h aria-pressed="true">12-hour</button>
                <button type="button" class="btn btn-sm btn-ghost" data-toggle-business aria-pressed="false">Business hours only</button>
                <button type="button" class="btn btn-sm btn-primary" data-add-city>+ Add city</button>
            </div>
        </div>

        <div class="picker" data-picker hidden>
            <label class="picker-label" for="home-city-search">Add a city</label>
            <input type="search" id="home-city-search" class="form-input picker-input" placeholder="Search 320 cities — e.g. Tokyo, São Paulo, Reykjavik…" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="home-city-results">
            <ul class="picker-results" id="home-city-results" role="listbox" aria-label="City results"></ul>
            <p class="picker-hint">Keyboard: ↑ ↓ to move, Enter to add, Esc to close. Picks save in this browser.</p>
        </div>

        <div class="clock-grid" data-clock-grid>
            <?php foreach ($defaultCities as $city): ?>
                <article class="clock-card" data-slug="<?= e($city['slug']) ?>" data-iana="<?= e($city['iana_timezone']) ?>"
                         data-name="<?= e($city['name']) ?>" data-country="<?= e($city['country_name']) ?>"
                         data-flag="<?= e($city['flag']) ?>" data-status="<?= e($city['status']) ?>">
                    <button type="button" class="clock-remove" data-remove-city aria-label="Remove <?= e($city['name']) ?>">×</button>
                    <div class="clock-card-head">
                        <span class="clock-flag" aria-hidden="true"><?= e($city['flag']) ?></span>
                        <h3 class="clock-city"><a href="<?= base_url('city/' . $city['slug']) ?>"><?= e($city['name']) ?></a></h3>
                        <span class="biz-dot biz-<?= e($city['status']) ?>" title="<?= e(TimeHelper::statusMeta($city['status'])['label']) ?>" aria-label="<?= e(TimeHelper::statusMeta($city['status'])['label']) ?>"><?= e(TimeHelper::statusMeta($city['status'])['icon']) ?></span>
                    </div>
                    <p class="clock-time mono" data-clock-time><?= e($city['now']['time_12h']) ?> <span class="clock-abbr"><?= e($city['now']['abbreviation']) ?></span></p>
                    <p class="clock-date" data-clock-date><?= e($city['now']['weekday']) ?>, <?= e($city['now']['date']) ?></p>
                    <p class="clock-meta mono"><span data-clock-offset><?= e($city['offset_label']) ?></span> · <span data-clock-dst><?= $city['now']['is_dst'] ? 'DST active' : 'No DST' ?></span></p>
                    <p class="clock-meta"><a href="<?= base_url('timezone/' . $city['iana_timezone']) ?>"><?= e($city['iana_timezone']) ?></a></p>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="empty-note" data-clock-empty hidden>No cities in this filter are in business hours right now.</p>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <h2 class="section-title-lg text-center">How it works</h2>
        <div class="steps-grid">
            <div class="step-card"><span class="step-num">1</span><h3>Pick your cities</h3><p>Add the places your team works from — they persist in your browser, no account needed.</p></div>
            <div class="step-card"><span class="step-num">2</span><h3>Convert or plan</h3><p>Turn “3 PM IST” into every timezone at once, or let the planner score every hour of the day.</p></div>
            <div class="step-card"><span class="step-num">3</span><h3>Share one link</h3><p>Conversions and plans encode everything in the URL — paste it into Slack or email and everyone sees the same grid.</p></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2 class="section-title">Popular cities</h2>
            <a class="section-count" href="<?= base_url('cities') ?>">All cities →</a>
        </div>
        <div class="city-chip-row">
            <?php foreach (($featuredCities ?? []) as $c): ?>
                <a class="city-chip" href="<?= base_url('city/' . $c['slug']) ?>"><span aria-hidden="true"><?= e(TimeHelper::flag($c['country_code'])) ?></span> <?= e($c['name']) ?></a>
            <?php endforeach; ?>
        </div>
        <p class="used-by">Used by remote teams, support desks, sales and recruiting across every timezone.</p>
    </div>
</section>

<section class="section section-alt" id="faq">
    <div class="container">
        <h2 class="section-title-lg text-center">Frequently asked questions</h2>
        <?php $faqFirst = true; ?>
        <?php foreach (($faqItems ?? []) as $faq): ?>
            <details class="faq-item"<?= $faqFirst ? ' open' : '' ?>>
                <summary class="faq-q"><?= e($faq['q']) ?></summary>
                <div class="faq-a"><p><?= e($faq['a']) ?></p></div>
            </details>
            <?php $faqFirst = false; ?>
        <?php endforeach; ?>
        <p class="text-center">More answers on the <a href="<?= base_url('faq') ?>">FAQ page</a> — or email us at <a href="mailto:info@onlinewebhub.com">info@onlinewebhub.com</a>.</p>
    </div>
</section>
