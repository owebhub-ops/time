<?php
/** @var string $appName */
/** @var string $updatedAt */
$email = 'info@onlinewebhub.com';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow">Legal</span>
        <h1 class="page-title">Cookie <span class="gradient-text">Policy</span></h1>
        <p class="page-lead">
            Which cookies we use, why, and how you can control them.
        </p>
    </div>
</section>

<section class="section">
    <div class="container legal-body">
        <p class="legal-meta">Last updated: <?= htmlspecialchars($updatedAt) ?></p>

        <h2>1. What cookies are</h2>
        <p>Cookies are small text files a website stores in your browser. They let the site remember things between page loads.</p>

        <h2>2. Cookies we use</h2>

        <table class="legal-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Purpose</th>
                    <th>Type</th>
                    <th>Duration</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><code>PHPSESSID</code></td>
                    <td>Session identifier; keeps your form data and flash messages.</td>
                    <td>Essential</td>
                    <td>Session</td>
                </tr>
                <tr>
                    <td><code>theme</code></td>
                    <td>Remembers light/dark preference.</td>
                    <td>Functional</td>
                    <td>1 year</td>
                </tr>
            </tbody>
        </table>

        <h2>3. Cookies we do not use</h2>
        <ul>
            <li>No advertising or profiling cookies.</li>
            <li>No cross-site tracking.</li>
            <li>No third-party analytics cookies.</li>
        </ul>

        <h2>4. How to control cookies</h2>
        <p>
            You can delete or block cookies at any time via your browser settings.
            Blocking <code>PHPSESSID</code> will break form submissions (contact form, theme toggle).
        </p>
        <ul>
            <li>Chrome: Settings → Privacy and security → Cookies</li>
            <li>Firefox: Settings → Privacy &amp; Security → Cookies</li>
            <li>Safari: Preferences → Privacy → Cookies</li>
            <li>Edge: Settings → Cookies and site permissions</li>
        </ul>

        <h2>5. Do Not Track</h2>
        <p>We honour the browser "Do Not Track" signal by not loading any analytics or advertising scripts.</p>

        <h2>6. Contact</h2>
        <p>Questions about cookies? Email <a href="mailto:<?= $email ?>"><?= $email ?></a>.</p>
    </div>
</section>