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
            <?= htmlspecialchars($appName) ?> operates this website. For any privacy question,
            contact <a href="mailto:<?= $email ?>"><?= $email ?></a>.
        </p>

        <h2>2. What we collect</h2>
        <ul>
            <li><strong>Calculator inputs</strong> — processed in your browser; not stored on our servers.</li>
            <li><strong>Contact form data</strong> — name, email, message; stored only to reply to you.</li>
            <li><strong>Server logs</strong> — IP address, timestamp, requested URL; retained 30 days for security.</li>
            <li><strong>Cookies</strong> — described in the <a href="<?= base_url('cookies') ?>">Cookie Policy</a>.</li>
        </ul>

        <h2>3. What we do not collect</h2>
        <ul>
            <li>No tracking pixels or third-party advertising scripts.</li>
            <li>No analytics that identify individual visitors.</li>
            <li>No payment information — the service is free.</li>
        </ul>

        <h2>4. Why we process data</h2>
        <p>We rely on legitimate interest (security, fraud prevention) and, for contact-form submissions, your consent.</p>

        <h2>5. Retention</h2>
        <p>Server logs are deleted after 30 days. Contact-form messages are deleted after 12 months unless ongoing correspondence requires longer.</p>

        <h2>6. Your rights</h2>
        <p>
            Under GDPR (and similar laws), you have the right to access, correct, delete
            or export your personal data. To exercise any of these rights,
            email <a href="mailto:<?= $email ?>"><?= $email ?></a>.
        </p>

        <h2>7. Security</h2>
        <p>The site is served over HTTPS. Contact-form submissions are validated and rate-limited to prevent abuse.</p>

        <h2>8. Changes</h2>
        <p>Material changes will be announced on this page with a new "last updated" date.</p>

        <h2>9. Contact</h2>
        <p>Questions? Email <a href="mailto:<?= $email ?>"><?= $email ?></a> or use our <a href="<?= base_url('contact') ?>">contact form</a>.</p>
    </div>
</section>