<?php
/** @var string $appName */
/** @var string $updatedAt */
$faqs = [
    [
        'q' => 'Are your time tools free to use?',
        'a' => 'Yes. Every time and date tool on the site is completely free. There are no accounts, no ads and no usage limits.',
    ],
    [
        'q' => 'How accurate are the time zone conversions?',
        'a' => 'Time zone data is sourced from the IANA tz database and refreshed on every release. Daylight-saving transitions and historical offsets are handled per-zone. Where assumptions apply — e.g. abbreviated zone names, ambiguous local times at DST rollover — we document them on the tool page itself.',
    ],
    [
        'q' => 'Do you store what I calculate?',
        'a' => 'No. Time and date calculations run entirely in your browser. Contact-form messages are stored only long enough to reply to you.',
    ],
    [
        'q' => 'Can I rely on these tools for scheduling?',
        'a' => 'The tools are provided for information and planning purposes. For contractual deadlines, legal filings or anything with a hard cut-off, always confirm against an authoritative source in the relevant jurisdiction.',
    ],
    [
        'q' => 'Why does my city show a different offset than expected?',
        'a' => 'Cities follow the time zone rules of their governing region, and those rules can change (DST policy shifts, historical adjustments). We sync with the IANA database on each release; if you spot a stale offset, email us via the contact form with the city name and the offset you expected.',
    ],
    [
        'q' => 'Do I need an account?',
        'a' => 'No. You can use every time tool immediately without signing up.',
    ],
    [
        'q' => 'Will you add more time tools?',
        'a' => 'Yes — we ship new tools regularly. If you have a request — a specific city, a calendar system, a time calculation — send it via the contact form.',
    ],
    [
        'q' => 'How do I report a bug or wrong result?',
        'a' => 'Please use the contact form and include the tool name, the inputs you used, your time zone, and the expected vs. actual result.',
    ],
    [
        'q' => 'Is the site accessible on mobile?',
        'a' => 'Yes. The site is responsive and touch-friendly down to 320px wide. Timers and clocks keep running in the background while you switch tabs.',
    ],
    [
        'q' => 'How do timers and countdowns handle background tabs?',
        'a' => 'Timers use the browser\'s monotonic clock, so they stay accurate even when the tab is backgrounded. If your device sleeps, the remaining time is recomputed on wake from the wall clock.',
    ],
];
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow">Help centre</span>
        <h1 class="page-title">Frequently Asked <span class="gradient-text">Questions</span></h1>
        <p class="page-lead">
            Answers to the questions we hear most. Can't find yours? <a href="<?= base_url('contact') ?>">Contact us</a>.
        </p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="faq-list">
            <?php foreach ($faqs as $i => $item): ?>
                <details class="faq-item" <?= $i === 0 ? 'open' : '' ?>>
                    <summary class="faq-q"><?= htmlspecialchars($item['q']) ?></summary>
                    <div class="faq-a">
                        <p><?= htmlspecialchars($item['a']) ?></p>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
        <p class="legal-meta">Last updated: <?= htmlspecialchars($updatedAt) ?></p>
    </div>
</section>