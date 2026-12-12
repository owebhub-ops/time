<?php
/** @var string $fromIana */
/** @var array $toIanas */
/** @var string $localWall */
/** @var array|null $result */
/** @var string $permalink */
/** @var array $timezoneList */
/** @var array $cityList */
/** @var array $warnings */
/** @var array $errors */
?>
<section class="page-hero">
    <div class="container">
        <p class="eyebrow">Timezone Converter</p>
        <h1 class="page-title">Convert any time, correctly</h1>
        <p class="page-lead">DST-aware conversion using the IANA database — no manual offset math. Cross-day results are labelled, and DST gaps/folds warn you.</p>
    </div>
</section>

<section class="section convert-section">
    <div class="container convert-layout">
        <form class="convert-form card" data-converter-form method="get" action="<?= base_url('convert') ?>">
            <div class="form-row">
                <label class="form-label" for="conv-from-tz">From timezone</label>
                <select id="conv-from-tz" class="form-input" data-converter-from>
                    <?php foreach ($timezoneList as $tz): ?>
                        <option value="<?= e($tz['iana_name']) ?>" <?= $tz['iana_name'] === $fromIana ? 'selected' : '' ?>>
                            <?= e($tz['iana_name']) ?> (<?= e($tz['abbreviation'] ?? '') ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <label class="form-label" for="conv-local">Date &amp; time (in the “from” zone)</label>
                <input type="datetime-local" id="conv-local" class="form-input mono" value="<?= e($localWall) ?>" data-converter-local required>
            </div>
            <div class="form-row">
                <label class="form-label" for="conv-to">To timezones (comma-separated, or pick cities)</label>
                <input type="text" id="conv-to" class="form-input mono" value="<?= e(implode(', ', $toIanas)) ?>" data-converter-to placeholder="America/Los_Angeles, Europe/London">
                <div class="city-chip-row small-chip-row">
                    <?php foreach (($cityList ?? []) as $c): ?>
                        <button type="button" class="city-chip" data-converter-add="<?= e($c['iana_timezone']) ?>"><?= e($c['name']) ?></button>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-right-left" aria-hidden="true"></i> Convert</button>
                <button type="button" class="btn btn-ghost" data-converter-now>Use now</button>
            </div>
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <?php if (!empty($warnings)): ?>
                <div class="alert alert-warning" role="alert"><ul><?php foreach ($warnings as $w): ?><li><?= e($w) ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <?php if (!empty($permalink)): ?>
                <p class="permalink-box">
                    <span>Shareable link</span>
                    <code class="mono" data-converter-permalink><?= e($permalink) ?></code>
                    <button type="button" class="btn btn-sm btn-ghost" data-copy="<?= e($permalink) ?>">Copy</button>
                </p>
            <?php endif; ?>
        </form>

        <div class="convert-results" data-converter-results aria-live="polite">
            <?php if ($result !== null): ?>
                <h2 class="section-title-lg">
                    <?= e($result['source']['time_12h']) ?> <span class="mono"><?= e($result['source']['abbreviation']) ?></span>
                    in <?= e($result['source']['iana']) ?>
                    <span class="result-sub"><?= e($result['source']['weekday']) ?>, <?= e($result['source']['date']) ?></span>
                </h2>
                <div class="result-rows">
                    <?php foreach ($result['results'] as $row): ?>
                        <article class="result-row">
                            <div class="result-main">
                                <span class="result-tz mono"><?= e($row['iana']) ?></span>
                                <span class="result-time mono"><?= e($row['time_12h']) ?> <?= e($row['abbreviation']) ?></span>
                                <?php if (!empty($row['day_label'])): ?><span class="day-label"><?= e($row['day_label']) ?></span><?php endif; ?>
                            </div>
                            <div class="result-meta">
                                <?= e($row['weekday']) ?>, <?= e($row['date']) ?> · UTC<?= e($row['offset']) ?>
                                · <?= $row['offset_diff_minutes'] >= 0 ? '+' : '' ?><?= e((string) $row['offset_diff_minutes']) ?> min vs source
                                <?php if ($row['is_dst']): ?> · DST<?php endif; ?>
                            </div>
                            <button type="button" class="btn btn-sm btn-ghost" data-copy="<?= e($row['time_12h'] . ' ' . $row['abbreviation'] . ' (' . $row['iana'] . ')' . ($row['day_label'] ? ' ' . $row['day_label'] : '')) ?>">Copy</button>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-note">Enter a date, time and at least one target timezone, then Convert.</p>
            <?php endif; ?>
        </div>
    </div>
</section>
