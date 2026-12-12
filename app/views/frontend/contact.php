<?php
/** @var string|null $flash */
/** @var array       $errors */
/** @var array       $old */
?>

<section class="page-hero">
    <div class="container">
        <span class="eyebrow">Contact</span>
        <h1 class="page-title">Let's <span class="gradient-text">talk</span></h1>
        <p class="page-lead">
            Questions, feedback, bug reports, or partnership ideas —
            we read every message and reply within 1–2 business days.
        </p>
    </div>
</section>

<section class="section">
    <div class="container contact-grid">

        <div class="contact-form-wrap">
            <?php if (!empty($flash)): ?>
                <div class="alert alert-success" role="status">
                    <?= htmlspecialchars($flash) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger" role="alert">
                    <strong>Please fix the following:</strong>
                    <ul>
                        <?php foreach ($errors as $e): ?>
                            <li><?= htmlspecialchars($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= base_url('contact') ?>" class="contact-form" novalidate>
                <!-- Honeypot: hidden from humans, visible to bots -->
                <div class="hp-field" aria-hidden="true">
                    <label for="website">Website</label>
                    <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                </div>

                <div class="form-row">
                    <label for="name" class="form-label">Name</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        class="form-input"
                        value="<?= htmlspecialchars($old['name'] ?? '') ?>"
                        placeholder="Jane Doe"
                        required
                        minlength="2"
                        maxlength="80"
                        autocomplete="name"
                    >
                </div>

                <div class="form-row">
                    <label for="email" class="form-label">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-input"
                        value="<?= htmlspecialchars($old['email'] ?? '') ?>"
                        placeholder="jane@example.com"
                        required
                        maxlength="254"
                        autocomplete="email"
                    >
                </div>

                <div class="form-row">
                    <label for="message" class="form-label">Message</label>
                    <textarea
                        id="message"
                        name="message"
                        class="form-input form-textarea"
                        rows="6"
                        placeholder="Tell us what's on your mind… (10–5000 characters)"
                        required
                        minlength="10"
                        maxlength="5000"
                    ><?= htmlspecialchars($old['message'] ?? '') ?></textarea>
                    <span class="form-hint">Minimum 10 characters. Please avoid pasting multiple links.</span>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    Send message
                </button>

                <p class="form-note">
                    We'll reply from <strong>info@onlinewebhub.com</strong>.
                    By sending a message you agree to our <a href="#">privacy policy</a>.
                </p>
            </form>
        </div>

        <aside class="contact-info">
            <div class="info-card">
                <div class="info-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                        <polyline points="22,6 12,13 2,6"></polyline>
                    </svg>
                </div>
                <h3>Email</h3>
                <p><a href="mailto:info@onlinewebhub.com">info@onlinewebhub.com</a></p>
                <p class="info-note">Best for detailed questions</p>
            </div>

            <div class="info-card">
                <div class="info-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                    </svg>
                </div>
                <h3>Phone</h3>
                <p><a href="tel:+1-555-0123">+1-555-0123</a></p>
                <p class="info-note">Mon–Fri, 9am–6pm UTC</p>
            </div>

            <div class="info-card">
                <div class="info-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                </div>
                <h3>Support hours</h3>
                <p>Mon–Fri, 9am–6pm UTC</p>
                <p class="info-note">Response within 1–2 business days</p>
            </div>

            <div class="info-card">
                <div class="info-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="2" y1="12" x2="22" y2="12"></line>
                        <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                    </svg>
                </div>
                <h3>Website</h3>
                <p><?= htmlspecialchars(config('app.url', base_url('/'))) ?></p>
                <p class="info-note">Find us online</p>
            </div>
        </aside>

    </div>
</section>