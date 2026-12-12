<?php
/** @var string $appName */
/** @var string $updatedAt */
$faqs = [
    [
        'q' => 'Are your calculators free to use?',
        'a' => 'Yes. Every calculator on the site is completely free. There are no accounts, no ads and no usage limits.',
    ],
    [
        'q' => 'How accurate are the results?',
        'a' => 'Each formula is reviewed against primary sources. Where assumptions apply — e.g. BMI thresholds, tax brackets, EMI schedules — we document them in the calculator page itself.',
    ],
    [
        'q' => 'Do you store what I calculate?',
        'a' => 'No. Calculations run in your browser. Contact-form messages are stored only long enough to reply to you.',
    ],
    [
        'q' => 'Can I use these calculators for financial decisions?',
        'a' => 'The tools are provided for information and education. They are not a substitute for professional financial, medical or legal advice.',
    ],
    [
        'q' => 'Do I need an account?',
        'a' => 'No. You can use every calculator immediately without signing up.',
    ],
    [
        'q' => 'Will you add more calculators?',
        'a' => 'Yes — we ship new tools regularly. If you have a request, send it via the contact form.',
    ],
    [
        'q' => 'How do I report a bug or wrong result?',
        'a' => 'Please use the contact form and include the calculator name, the inputs, and the expected vs. actual result.',
    ],
    [
        'q' => 'Is the site accessible on mobile?',
        'a' => 'Yes. The site is responsive and touch-friendly down to 320px wide.',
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