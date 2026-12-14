<?php
/** @var string $appName */
?>

<!-- ============ ABOUT HERO ============ -->
<section class="page-hero">
    <div class="container">
        <span class="eyebrow">About Us</span>
        <h1 class="page-title">
            Built for people who need <span class="gradient-text">time they can trust</span>
        </h1>
        <p class="page-lead">
            We make professional-grade time and date tools accessible to everyone —
            no sign-ups, no ads, no clutter. Just fast, accurate utilities for
            world clocks, timezone conversion, timers and date math.
        </p>
    </div>
</section>

<!-- ============ MISSION ============ -->
<section class="section">
    <div class="container about-grid">
        <div class="about-text">
            <h2 class="section-title-lg">Our mission</h2>
            <p>
                Most online time converters are buried under ads, require accounts,
                or produce results nobody can verify. We started this project
                because we were tired of that — and we suspected millions of
                people were too.
            </p>
            <p>
                Every tool we publish is built on transparent, auditable logic.
                Time zone data is sourced from the IANA tz database; date math
                follows ISO-8601 where applicable. Where there's ambiguity, we
                explain our assumptions on the tool page.
            </p>
            <p>
                The result is a small, focused suite of tools that do one thing
                each — accurately.
            </p>
        </div>

        <aside class="about-stats">
            <div class="stat-card">
                <span class="stat-num">12+</span>
                <span class="stat-label">Time tools</span>
            </div>
            <div class="stat-card">
                <span class="stat-num">0</span>
                <span class="stat-label">Ads shown</span>
            </div>
            <div class="stat-card">
                <span class="stat-num">0</span>
                <span class="stat-label">Accounts required</span>
            </div>
            <div class="stat-card">
                <span class="stat-num">100%</span>
                <span class="stat-label">Free forever</span>
            </div>
        </aside>
    </div>
</section>

<!-- ============ VALUES ============ -->
<section class="section section-alt">
    <div class="container">
        <h2 class="section-title-lg text-center">What we value</h2>
        <p class="section-sub text-center">
            Three principles guide every tool we build.
        </p>

        <div class="value-grid">
            <article class="value-card">
                <div class="value-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2 2 7l10 5 10-5-10-5z"></path>
                        <path d="m2 17 10 5 10-5"></path>
                        <path d="m2 12 10 5 10-5"></path>
                    </svg>
                </div>
                <h3>Accuracy first</h3>
                <p>
                    Time zone data is refreshed from the IANA tz database on
                    every release. If we can't verify a rule, we say so.
                </p>
            </article>

            <article class="value-card">
                <div class="value-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <path d="M12 6v6l4 2"></path>
                    </svg>
                </div>
                <h3>Speed matters</h3>
                <p>
                    Every page loads in under a second on a phone. Times and
                    results update as you type.
                </p>
            </article>

            <article class="value-card">
                <div class="value-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                </div>
                <h3>Privacy by default</h3>
                <p>
                    Time and date calculations run in your browser. We don't
                    store inputs, track queries, or sell data.
                </p>
            </article>
        </div>
    </div>
</section>

<!-- ============ STORY / TIMELINE ============ -->
<section class="section">
    <div class="container">
        <h2 class="section-title-lg text-center">How we got here</h2>

        <ol class="timeline">
            <li class="timeline-item">
                <span class="timeline-dot" aria-hidden="true"></span>
                <div class="timeline-body">
                    <span class="timeline-year">2023</span>
                    <h3>The idea</h3>
                    <p>Started as a personal need: clean, ad-free timezone conversion and date math.</p>
                </div>
            </li>
            <li class="timeline-item">
                <span class="timeline-dot" aria-hidden="true"></span>
                <div class="timeline-body">
                    <span class="timeline-year">2024</span>
                    <h3>The first tools</h3>
                    <p>Shipped world clock, timezone converter, date difference and Unix timestamp tools to friends and colleagues.</p>
                </div>
            </li>
            <li class="timeline-item">
                <span class="timeline-dot" aria-hidden="true"></span>
                <div class="timeline-body">
                    <span class="timeline-year">2025</span>
                    <h3>The full suite</h3>
                    <p>Expanded to 12 time and date tools covering world clocks, timers, calendar math and astronomy.</p>
                </div>
            </li>
            <li class="timeline-item">
                <span class="timeline-dot" aria-hidden="true"></span>
                <div class="timeline-body">
                    <span class="timeline-year">Today</span>
                    <h3>Open and free</h3>
                    <p>Free to use, no accounts, no tracking. Built to last.</p>
                </div>
            </li>
        </ol>
    </div>
</section>

<!-- ============ CTA ============ -->
<section class="section section-cta">
    <div class="container text-center">
        <h2 class="section-title-lg">Ready to try it?</h2>
        <p class="section-sub">Pick a time tool — no sign-up needed.</p>
        <a href="<?= base_url('/') ?>#tools" class="btn btn-primary">Browse time tools</a>
    </div>
</section>