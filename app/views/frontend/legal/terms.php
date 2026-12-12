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
            The rules that apply when you use this website.
        </p>
    </div>
</section>

<section class="section">
    <div class="container legal-body">
        <p class="legal-meta">Last updated: <?= htmlspecialchars($updatedAt) ?></p>

        <h2>1. Acceptance</h2>
        <p>By using <?= htmlspecialchars($appName) ?>, you agree to these terms. If you do not agree, please do not use the site.</p>

        <h2>2. Use of the service</h2>
        <p>You may use the calculators for lawful purposes only. You must not:</p>
        <ul>
            <li>Attempt to disrupt, overload or reverse-engineer the service;</li>
            <li>Scrape or crawl the site in a way that harms other users;</li>
            <li>Submit malicious content through the contact form.</li>
        </ul>

        <h2>3. No professional advice</h2>
        <p>
            The calculators and their results are for informational purposes.
            They are <strong>not</strong> financial, medical, legal or tax advice.
            Always verify results with a qualified professional before making important decisions.
        </p>

        <h2>4. Accuracy</h2>
        <p>
            We make reasonable efforts to keep formulas accurate and up to date, but
            we do not guarantee correctness in every edge case. Where a result seems
            wrong, please <a href="<?= base_url('contact') ?>">report it</a>.
        </p>

        <h2>5. Intellectual property</h2>
        <p>The site design, source code, and written content are ours. You may not copy them wholesale. Individual calculator results belong to you.</p>

        <h2>6. Third-party links</h2>
        <p>Links to external sites are provided for convenience. We are not responsible for their content or privacy practices.</p>

        <h2>7. Limitation of liability</h2>
        <p>
            To the maximum extent permitted by law, <?= htmlspecialchars($appName) ?> is not
            liable for any loss arising from your use of the calculators, including
            decisions made based on their results.
        </p>

        <h2>8. Changes</h2>
        <p>We may update these terms. Continued use after changes means you accept the new version.</p>

        <h2>9. Governing law</h2>
        <p>These terms are governed by the laws of the jurisdiction where the site owner operates.</p>

        <h2>10. Contact</h2>
        <p>Questions? Email <a href="mailto:<?= $email ?>"><?= $email ?></a>.</p>
    </div>
</section>