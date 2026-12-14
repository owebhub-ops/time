<?php
/** @var string $appName */
/** @var string $updatedAt */
$email = 'info@onlinewebhub.com';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow">Legal</span>
        <h1 class="page-title">Terms of <span class="gradient-text">Service</span></h1>
        <p class="page-lead">
            The rules that apply when you use time.onlinewebhub.com and its time and date tools.
        </p>
    </div>
</section>

<section class="section">
    <div class="container legal-body">
        <p class="legal-meta">Last updated: <?= htmlspecialchars($updatedAt) ?></p>

        <h2>1. Acceptance</h2>
        <p>
            These terms govern your use of <?= htmlspecialchars($appName) ?>, an online collection of
            time and date tools including time zone converters, date difference and age calculators,
            countdowns, Unix timestamp converters and related utilities. By using the site, you agree
            to these terms. If you do not agree, please do not use the site.
        </p>

        <h2>2. Use of the service</h2>
        <p>You may use the tools for lawful purposes only. You must not:</p>
        <ul>
            <li>Attempt to disrupt, overload or reverse-engineer the service;</li>
            <li>Scrape or crawl the site in a way that harms other users or exceeds reasonable request rates;</li>
            <li>Submit malicious content through the contact form;</li>
            <li>Use automated tools to abuse the time zone or timestamp endpoints.</li>
        </ul>

        <h2>3. Time zone, DST and calendar data</h2>
        <p>
            Time zone offsets, daylight saving time (DST) rules and calendar data are derived from
            public time zone databases and are updated periodically. Governments may change time zone
            boundaries, DST schedules or calendar rules with little or no notice, and historical data
            for some regions may be incomplete or approximate.
        </p>
        <p>
            Results also depend on the clock and time zone settings of your own device and browser.
            If your device is misconfigured, the results shown may not match the official local time.
        </p>

        <h2>4. No professional advice</h2>
        <p>
            The tools and their results are for informational and convenience purposes only. They are
            <strong>not</strong> financial, medical, legal or tax advice, and they are not an official
            timekeeping authority. Do not rely on this site for legally binding deadlines, court or
            filing cutoffs, aviation, navigation, medical dosing schedules, or other time-critical
            decisions. Always confirm important times against an authoritative source and with a
            qualified professional.
        </p>

        <h2>5. Accuracy</h2>
        <p>
            We make reasonable efforts to keep calculations and time zone data accurate and up to date,
            but we do not guarantee correctness in every edge case — including DST transitions, leap
            years, historical dates, unusual calendar systems or regions with irregular time changes.
            Where a result seems wrong, please <a href="<?= base_url('contact') ?>">report it</a>.
        </p>

        <h2>6. Saved events and preferences</h2>
        <p>
            If you use features that save events, countdowns or preferences, you are responsible for the
            accuracy of the details you enter. Stored information is handled as described in our Privacy
            Policy. Clearing your browser storage or cookies may remove saved items.
        </p>

        <h2>7. Intellectual property</h2>
        <p>
            The site design, source code and written content are ours. You may not copy them wholesale.
            Results generated from your own inputs belong to you.
        </p>

        <h2>8. Third-party links and data sources</h2>
        <p>
            Links to external sites and references to third-party time zone databases are provided for
            convenience. We are not responsible for their content, availability or privacy practices.
        </p>

        <h2>9. Limitation of liability</h2>
        <p>
            To the maximum extent permitted by law, <?= htmlspecialchars($appName) ?> is not liable for
            any loss arising from your use of the tools, including missed deadlines, scheduling errors,
            or decisions made based on their results.
        </p>

        <h2>10. Changes</h2>
        <p>We may update these terms. Continued use after changes means you accept the new version.</p>

        <h2>11. Governing law</h2>
        <p>These terms are governed by the laws of the jurisdiction where the site owner operates.</p>

        <h2>12. Contact</h2>
        <p>Questions? Email <a href="mailto:<?= $email ?>"><?= $email ?></a>.</p>
    </div>
</section>