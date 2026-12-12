<?php
/** @var array|null $grid */
/** @var array $cities */
/** @var int $businessStart */
/** @var int $businessEnd */
/** @var string $refDate */
/** @var string $shareQuery */
/** @var string|null $savedSlug */
use App\Helpers\TimeHelper;

$statusIcon = ['business' => '●', 'borderline' => '◐', 'night' => '☾', 'outside' => '○'];
?>
<section class="page-hero">
    <div class="container">
        <p class="eyebrow">Meeting Planner</p>
        <h1 class="page-title">Find a slot that works everywhere</h1>
        <p class="page-lead">One row per city, 24 UTC hours across. Dark green = business hours (your chosen window), light green = edge of day, red-tinted ☾ = night.</p>
    </div>
</section>

<section class="section plan-section">
    <div class="container">
        <?php if (!empty($flash)): ?>
            <?php foreach ($flash as $type => $msg): ?>
                <div class="alert alert-<?= e($type === 'error' ? 'danger' : $type) ?>" role="status"><?= e((string) $msg) ?></div>
            <?php endforeach; ?>
        <?php endif; ?>

        <form class="plan-controls card" method="get" action="<?= base_url('plan') ?>" data-plan-form>
            <div class="form-row">
                <label class="form-label" for="plan-cities">Cities (comma-separated slugs)</label>
                <input type="text" id="plan-cities" name="cities" class="form-input mono"
                       value="<?= e(implode(',', array_column($cities ?? [], 'slug'))) ?>" data-plan-cities
                       placeholder="tokyo,london,new-york,delhi">
                <div class="picker" data-picker>
                    <input type="search" class="form-input picker-input" data-plan-search placeholder="Search a city to add…" autocomplete="off" role="combobox" aria-expanded="false" aria-label="Add city to plan">
                    <ul class="picker-results" data-plan-results role="listbox" aria-label="City results"></ul>
                </div>
                <div class="city-chip-row" data-plan-chips>
                    <?php foreach (($cities ?? []) as $c): ?>
                        <span class="city-chip plan-chip"><?= e(TimeHelper::flag($c['country_code'])) ?> <?= e($c['name']) ?>
                            <button type="button" data-plan-remove="<?= e($c['slug']) ?>" aria-label="Remove <?= e($c['name']) ?>">×</button>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="plan-controls-row">
                <div class="form-row">
                    <label class="form-label" for="plan-start">Business from</label>
                    <select id="plan-start" name="hours_start" class="form-input" data-plan-start>
                        <?php for ($h = 0; $h < 24; $h++): ?><option value="<?= $h ?>" <?= $h === $businessStart ? 'selected' : '' ?>><?= sprintf('%02d:00', $h) ?></option><?php endfor; ?>
                    </select>
                </div>
                <div class="form-row">
                    <label class="form-label" for="plan-end">until</label>
                    <select id="plan-end" name="hours_end" class="form-input" data-plan-end>
                        <?php for ($h = 1; $h <= 24; $h++): ?><option value="<?= $h ?>" <?= $h === $businessEnd ? 'selected' : '' ?>><?= sprintf('%02d:00', $h % 24) ?></option><?php endfor; ?>
                    </select>
                </div>
                <div class="form-row">
                    <label class="form-label" for="plan-date">Date (UTC anchor)</label>
                    <input type="date" id="plan-date" name="date" class="form-input mono" value="<?= e($refDate) ?>" data-plan-date>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Update grid</button>
                </div>
            </div>
        </form>

        <?php if ($grid !== null): ?>
        <div class="plan-toolbar">
            <button type="button" class="btn btn-primary" data-plan-best><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> Suggest 3 best slots</button>
            <button type="button" class="btn btn-ghost" data-plan-copy-url>Copy share URL</button>
            <button type="button" class="btn btn-ghost" data-plan-image>Save as image</button>
            <button type="button" class="btn btn-ghost" onclick="window.print()">Print</button>
            <span class="plan-anchor">Grid date (UTC): <span class="mono"><?= e($grid['anchor_date']) ?></span> · Business <?= sprintf('%02d:00', $businessStart) ?>–<?= sprintf('%02d:00', $businessEnd % 24) ?> local</span>
        </div>

        <div class="plan-overlap" data-plan-overlap>
            <?php if ($grid['has_common']): ?>
                <h2 class="section-title">Common business hours</h2>
                <ul class="overlap-list">
                    <?php foreach ($grid['overlap_ranges'] as $range): ?>
                        <li class="mono"><?= e($range['label']) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <h2 class="section-title">No common slot for everyone</h2>
                <p>Closest 1-hour window:
                    <strong class="mono" data-plan-closest><?= e($grid['closest_window']['label'] ?? '') ?></strong>
                    <span class="overlap-note">(${(int)($grid['closest_window']['business_count'] ?? 0)} of <?= count($cities) ?> cities in business hours; it minimises how many people are at night.)</span>
                </p>
            <?php endif; ?>
            <div class="best-slots" data-plan-best-results hidden>
                <h3>Best slots</h3>
                <ol>
                    <?php foreach ($grid['best_slots'] as $slot): ?>
                        <li><span class="mono"><?= e($slot['utc_label']) ?> UTC</span> — <?= (int) $slot['business_count'] ?>/<?= count($cities) ?> in business hours
                            <span class="best-times mono"><?= e(implode(' · ', array_map(static fn (array $c): string => $c['time'], $slot['per_city']))) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </div>

        <div class="plan-grid-wrap" data-plan-grid-wrap id="plan-grid">
            <div class="plan-grid" role="grid" aria-label="Meeting planner grid: UTC hours across, cities down"
                 data-plan-grid data-anchor-date="<?= e($grid['anchor_date']) ?>"
                 data-cities-json='<?= e(json_encode(array_column($cities, 'slug'))) ?>'>
                <div class="plan-corner" role="columnheader">UTC →</div>
                <?php for ($h = 0; $h < 24; $h++): ?>
                    <div class="plan-hour mono" role="columnheader" data-plan-hour="<?= $h ?>"><?= sprintf('%02d', $h) ?></div>
                <?php endfor; ?>

                <?php foreach ($grid['columns'][0]['per_city'] as $ci => $firstCell): ?>
                    <?php $city = $cities[$ci]; ?>
                    <div class="plan-city-label" role="rowheader">
                        <span aria-hidden="true"><?= e(TimeHelper::flag($city['country_code'])) ?></span>
                        <a href="<?= base_url('city/' . $city['slug']) ?>"><?= e($city['name']) ?></a>
                        <span class="plan-city-tz mono"><?= e($city['iana_timezone']) ?></span>
                    </div>
                    <?php for ($h = 0; $h < 24; $h++): $cell = $grid['columns'][$h]['per_city'][$ci]; ?>
                        <div class="plan-cell cell-<?= e($cell['status']) ?> <?= $grid['columns'][$h]['all_business'] ? 'cell-all-business' : '' ?>"
                             role="gridcell" tabindex="0"
                             data-utc-hour="<?= $h ?>" data-city="<?= e($city['slug']) ?>" data-status="<?= e($cell['status']) ?>"
                             data-local-time="<?= e($cell['time']) ?>" data-local-date="<?= e($cell['date']) ?>"
                             aria-label="<?= e($city['name']) ?> at <?= e($cell['time']) ?> UTC hour <?= sprintf('%02d', $h) ?>: <?= e(TimeHelper::statusMeta($cell['status'])['label']) ?>">
                            <span aria-hidden="true"><?= $statusIcon[$cell['status']] ?? '' ?></span>
                        </div>
                    <?php endfor; ?>
                <?php endforeach; ?>
                <div class="plan-now-line" data-plan-now-line aria-hidden="true"></div>
            </div>
        </div>
        <div class="plan-hover mono" data-plan-hover role="status">Hover a column to see every city at that hour.</div>

        <ul class="legend" aria-label="Legend">
            <li><span class="legend-swatch cell-business">●</span> Business (<?= sprintf('%02d', $businessStart) ?>–<?= sprintf('%02d', $businessEnd % 24) ?>)</li>
            <li><span class="legend-swatch cell-borderline">◐</span> Edge of day</li>
            <li><span class="legend-swatch cell-outside">○</span> Outside</li>
            <li><span class="legend-swatch cell-night">☾</span> Night (22–07)</li>
            <li><span class="legend-swatch cell-all-business">★</span> Everyone in business</li>
        </ul>
        <?php else: ?>
            <p class="empty-note">Add 2–8 cities above to build the grid.</p>
        <?php endif; ?>

        <form class="card save-plan-form" method="post" action="<?= base_url('plan') ?>">
            <?= csrf_field() ?>
            <h2 class="section-title">Save this plan</h2>
            <input type="hidden" name="cities" value="<?= e(implode(',', array_column($cities ?? [], 'slug'))) ?>" data-plan-save-cities>
            <input type="hidden" name="hours_start" value="<?= (int) $businessStart ?>">
            <input type="hidden" name="hours_end" value="<?= (int) $businessEnd ?>">
            <div class="form-row">
                <label class="form-label" for="plan-notes">Notes (optional)</label>
                <input type="text" id="plan-notes" name="notes" class="form-input" maxlength="500" placeholder="e.g. Q3 sync — keep recurring">
            </div>
            <button type="submit" class="btn btn-primary">Save &amp; get share link</button>
            <span class="form-note">Stateless share link without saving: <code class="mono"><?= e('/plan?' . ($shareQuery ?? '')) ?></code></span>
        </form>
    </div>
</section>
