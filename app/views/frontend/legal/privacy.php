<?php
/** @var string $appName */
/** @var string $updatedAt */
$email = 'info@onlinewebhub.com';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow">Legal</span>
        <h1 class="page-title">Privacy <span class="gradient-text">Policy</span></h1>
        <p class="page-lead">
            We collect as little as possible and never sell personal data.
        </p>
    </div>
</section>

<section class="section">
    <div class="container legal-body">
        <p class="legal-meta">Last updated: <?= htmlspecialchars($updatedAt) ?></p>

        <h2>1. Who we are</h2>
        <p>
            <?= htmlspecialchars($appName) ?> operates this website — a suite of free
            time and date tools. For any privacy question, contact
            <a href="mailto:<?= $email ?>"><?= $email ?></a>.
        </p>

        <h2>2. What we collect</h2>
        <ul>
            <li><strong>Time tool inputs</strong> — processed in your browser; not stored on our servers. This includes dates, cities, time zones and any values you enter into a converter, timer or calculator.</li>
            <li><strong>Saved plans</strong> — if you choose to save a meeting plan, we store the city slugs, business-hour window, optional note, and a random share slug. Saved plans expire after 90 days.</li>
            <li><strong>Contact form data</strong> — name, email, message; stored only to reply to you.</li>
            <li><strong>Server logs</strong> — IP address, timestamp, requested URL, and user agent; retained 30 days for security.</li>
            <li><strong>Cookies</strong> — a session cookie and a flash-message cookie; described in the <a href="<?= base_url('cookies') ?>">Cookie Policy</a>.</li>
        </ul>

        <h2>3. What we do not collect</h2>
        <ul>
            <li>No tracking pixels or third-party advertising scripts.</li>
            <li>No analytics that identify individual visitors.</li>
            <li>No precise geolocation — sunrise/sunset tools use a location you type, not your device's GPS.</li>
            <li>No payment information — the service is free.</li>
        </ul>

        <h2>4. Why we process data</h2>
        <p>
            We rely on legitimate interest (security, fraud prevention) for server logs,
            on your consent for contact-form submissions, and on performance of a request
            for saved plans you ask us to persist.
        </p>

        <h2>5. Retention</h2>
        <p>
            Server logs are deleted after 30 days. Contact-form messages are deleted after
            12 months unless ongoing correspondence requires longer. Saved plans expire
            automatically after 90 days and can be removed sooner on request.
        </p>

        <h2>6. Your rights</h2>
        <p>
            Under GDPR (and similar laws), you have the right to access, correct, delete
            or export your personal data. To exercise any of these rights — including
            deleting a saved plan — email <a href="mailto:<?= $email ?>"><?= $email ?></a>.
        </p>

        <h2>7. Security</h2>
        <p>
            The site is served over HTTPS. Contact-form submissions are validated and
            rate-limited to prevent abuse. Saved plans use non-guessable random slugs
            and are not indexed by search engines.
        </p>

        <h2>8. Third parties</h2>
        <p>
            We do not share personal data with third parties. Time zone lookups are
            resolved from a bundled copy of the IANA tz database; no per-request call
            to an external service is made for time conversions.
        </p>

        <h2>9. Changes</h2>
        <p>Material changes will be announced on this page with a new "last updated" date.</p>

        <h2>10. Contact</h2>
        <p>
            Questions? Email <a href="mailto:<?= $email ?>"><?= $email ?></a>
            or use our <a href="<?= base_url('contact') ?>">contact form</a>.
        </p>
    </div>
</section>