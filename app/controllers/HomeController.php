<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\View;

class HomeController
{
    /** Bump when the time-tool catalogue changes — feeds `dateModified`. */
    private const CATALOG_UPDATED = '2025-01-01';

    public function index(): void
    {
        $tools = [
            ['name' => 'World Clock',            'icon' => '🌍', 'slug' => 'world-clock',   'desc' => 'Live time in 50+ cities and capitals.',                   'tags' => 'clock timezone world time'],
            ['name' => 'Time Zone Converter',    'icon' => '🌐', 'slug' => 'timezone',      'desc' => 'Convert a time between any two zones.',                   'tags' => 'timezone convert gmt utc ist est'],
            ['name' => 'Countdown Timer',        'icon' => '⏳', 'slug' => 'countdown',     'desc' => 'Count down to a date, event or deadline.',                 'tags' => 'countdown timer event deadline'],
            ['name' => 'Stopwatch',              'icon' => '⏱️', 'slug' => 'stopwatch',     'desc' => 'Precise stopwatch with lap tracking.',                     'tags' => 'stopwatch timer lap'],
            ['name' => 'Date Difference',        'icon' => '📅', 'slug' => 'date-diff',     'desc' => 'Days, weeks and months between two dates.',                'tags' => 'date difference days between'],
            ['name' => 'Age Calculator',         'icon' => '🎂', 'slug' => 'age',           'desc' => 'Exact age in years, months, days, hours.',                 'tags' => 'age birthday years old'],
            ['name' => 'Unix Timestamp',         'icon' => '🔢', 'slug' => 'timestamp',     'desc' => 'Convert between Unix time and human dates.',               'tags' => 'unix timestamp epoch convert'],
            ['name' => 'Week Number',            'icon' => '🗓️', 'slug' => 'week-number',   'desc' => 'ISO week number, week start/end, quarter.',                'tags' => 'week number iso calendar'],
            ['name' => 'Time Calculator',        'icon' => '➕', 'slug' => 'time-calc',     'desc' => 'Add or subtract hours, minutes and seconds.',              'tags' => 'add time hours minutes seconds'],
            ['name' => 'Moon Phase',             'icon' => '🌙', 'slug' => 'moon-phase',    'desc' => "Today's lunar phase and next new/full moon.",              'tags' => 'moon phase lunar calendar'],
            ['name' => 'Sunrise / Sunset',       'icon' => '🌅', 'slug' => 'sun-times',     'desc' => 'Sunrise, sunset and daylight for your location.',           'tags' => 'sunrise sunset daylight dawn dusk'],
            ['name' => 'Working Days',           'icon' => '💼', 'slug' => 'working-days',  'desc' => 'Business days between two dates, holiday-aware.',           'tags' => 'working days business holiday'],
        ];

        View::render('frontend/home', [
            'appName' => config('app.name', 'OWH Time'),
            'tools'   => $tools,

            'title'           => 'Time Tools — World Clock, Timezone Converter, Timers',
            'metaDescription' => 'Free time and date tools: world clock, timezone converter, countdown timer, date difference, Unix timestamp and more. No sign-up.',
            'metaKeywords'    => 'world clock, timezone converter, countdown timer, stopwatch, unix timestamp, time calculator, date difference',
            'canonical'       => base_url('/'),
            'robots'          => 'index, follow, max-image-preview:large',
            'ogType'          => 'website',
            'ogImage'         => asset_url('images/og-time.png'),
            'ogImageAlt'      => 'OWH Time — free time and date tools',
            'jsonLd' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'Organization',
                        '@id'   => base_url('/') . '#organization',
                        'name'  => config('app.name', 'OWH Time'),
                        'url'   => base_url('/'),
                        'logo'  => [
                            '@type'  => 'ImageObject',
                            'url'    => asset_url('images/android-chrome-512x512.png'),
                            'width'  => 512,
                            'height' => 512,
                        ],
                    ],
                    [
                        '@type'       => 'WebSite',
                        '@id'         => base_url('/') . '#website',
                        'url'         => base_url('/'),
                        'name'        => config('app.name', 'OWH Time'),
                        'description' => 'Free time and date tools for world clocks, timezone conversion, timers and more.',
                        'inLanguage'  => 'en',
                        'publisher'   => ['@id' => base_url('/') . '#organization'],
                    ],
                    [
                        '@type'             => 'WebPage',
                        '@id'               => base_url('/') . '#webpage',
                        'url'               => base_url('/'),
                        'name'              => 'Time Tools — World Clock, Timezone Converter, Timers',
                        'description'       => 'Free time and date tools: world clock, timezone converter, countdown timer and more.',
                        'inLanguage'        => 'en',
                        'isPartOf'          => ['@id' => base_url('/') . '#website'],
                        'about'             => ['@id' => base_url('/') . '#organization'],
                        'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => asset_url('images/og-time.png')],
                    ],
                    [
                        '@type'           => 'ItemList',
                        '@id'             => base_url('/') . '#tool-list',
                        'name'            => 'Time Tool Directory',
                        'numberOfItems'   => count($tools),
                        'itemListElement' => array_map(
                            static fn(array $t, int $i) => [
                                '@type'    => 'ListItem',
                                'position' => $i + 1,
                                'url'      => base_url('time/' . $t['slug']),
                                'name'     => $t['name'],
                            ],
                            $tools,
                            array_keys($tools)
                        ),
                    ],
                ],
            ],
        ]);
    }

    public function about(): void
    {
        $url = base_url('about');

        View::render('frontend/about', [
            'title'           => 'About Us — Why We Build Free Time Tools',
            'metaDescription' => 'Independent, ad-free time and date tools with transparent methods. Learn our accuracy standards, privacy stance and how the suite is built.',
            'metaKeywords'    => 'about onlinewebhub, time tool accuracy, privacy-first time tools',
            'canonical'       => $url,
            'robots'          => 'index, follow, max-image-preview:large',
            'ogType'          => 'website',
            'ogImage'         => asset_url('images/og-about.png'),
            'ogImageAlt'      => 'About OWH Time',
            'jsonLd' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type'        => 'AboutPage',
                        '@id'          => $url . '#webpage',
                        'url'          => $url,
                        'name'         => 'About Us — Why We Build Free Time Tools',
                        'description'  => 'Independent, ad-free time and date tools with transparent methods and documented assumptions.',
                        'inLanguage'   => 'en',
                        'dateModified' => self::CATALOG_UPDATED,
                        'isPartOf'     => ['@id' => base_url('/') . '#website'],
                        'about'        => ['@id' => base_url('/') . '#organization'],
                    ],
                    [
                        '@type'           => 'BreadcrumbList',
                        '@id'             => $url . '#breadcrumb',
                        'itemListElement' => [
                            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home',  'item' => base_url('/')],
                            ['@type' => 'ListItem', 'position' => 2, 'name' => 'About', 'item' => $url],
                        ],
                    ],
                ],
            ],
        ]);
    }

    public function contact(): void
    {
        $flash  = $_SESSION['flash']  ?? null;
        $errors = $_SESSION['errors'] ?? [];
        $old    = $_SESSION['old']    ?? [];
        unset($_SESSION['flash'], $_SESSION['errors'], $_SESSION['old']);

        $_SESSION['contact_form_ts'] = time();

        $url = base_url('contact');

        View::render('frontend/contact', [
            'title'           => 'Contact Us — Support & Feedback',
            'metaDescription' => 'Questions about a time tool, a wrong result, or a partnership idea? Email info@onlinewebhub.com — we reply within 1–2 business days.',
            'metaKeywords'    => 'contact time tool support, feedback, report bug',
            'canonical'       => $url,
            'robots'          => 'index, follow, max-image-preview:large',
            'ogType'          => 'website',
            'ogImage'         => asset_url('images/og-contact.png'),
            'ogImageAlt'      => 'Contact OWH Time',
            'jsonLd' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type'       => 'ContactPage',
                        '@id'         => $url . '#webpage',
                        'url'         => $url,
                        'name'        => 'Contact Us — Support & Feedback',
                        'description' => 'Get in touch for support, feedback or partnership inquiries.',
                        'inLanguage'  => 'en',
                        'isPartOf'    => ['@id' => base_url('/') . '#website'],
                        'about'       => ['@id' => base_url('/') . '#organization'],
                        'mainEntity'  => [
                            '@type'        => 'Organization',
                            'name'         => config('app.name', 'OWH Time'),
                            'email'        => 'info@onlinewebhub.com',
                            'contactPoint' => [
                                '@type'             => 'ContactPoint',
                                'contactType'       => 'customer support',
                                'email'             => 'info@onlinewebhub.com',
                                'availableLanguage' => ['en'],
                            ],
                        ],
                    ],
                    [
                        '@type'           => 'BreadcrumbList',
                        '@id'             => $url . '#breadcrumb',
                        'itemListElement' => [
                            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home',    'item' => base_url('/')],
                            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Contact', 'item' => $url],
                        ],
                    ],
                ],
            ],
            'flash'  => $flash,
            'errors' => $errors,
            'old'    => $old,
        ]);
    }

    public function submitContact(): void
    {
        $name    = trim((string) ($_POST['name']    ?? ''));
        $email   = trim((string) ($_POST['email']   ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));

        // ---------- 1. Honeypot ----------
        if (!empty($_POST['website'])) {
            $_SESSION['flash'] = 'Thank you. Your message has been received.';
            View::redirect('contact');
        }

        // ---------- 2. Time-trap ----------
        $formTs = (int) ($_SESSION['contact_form_ts'] ?? 0);
        if ($formTs === 0 || (time() - $formTs) < 3) {
            $_SESSION['errors'] = ['Form submitted too quickly. Please try again.'];
            $_SESSION['old']    = compact('name', 'email', 'message');
            View::redirect('contact');
        }
        if ((time() - $formTs) > 1800) {
            $_SESSION['errors'] = ['This form expired. Please refresh and try again.'];
            View::redirect('contact');
        }

        // ---------- 3. Rate limit ----------
        $now  = time();
        $hits = $_SESSION['contact_hits'] ?? [];
        $hits = array_values(array_filter($hits, fn($t) => $now - $t < 600));
        if (count($hits) >= 3) {
            $_SESSION['errors'] = ['Too many attempts. Please wait a few minutes.'];
            View::redirect('contact');
        }
        $hits[] = $now;
        $_SESSION['contact_hits'] = $hits;

        // ---------- 4. Field validation ----------
        $errors = [];

        if ($name === '') {
            $errors[] = 'Name is required.';
        } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            $errors[] = 'Name must be 2–80 characters.';
        } elseif (!preg_match("/^[\p{L}\p{M} .'\-]+$/u", $name)) {
            $errors[] = 'Name contains invalid characters.';
        }

        if ($email === '') {
            $errors[] = 'Email is required.';
        } elseif (mb_strlen($email) > 254) {
            $errors[] = 'Email is too long.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif (preg_match('/[\r\n]/', $email)) {
            $errors[] = 'Invalid email.';
        }

        if ($message === '') {
            $errors[] = 'Message is required.';
        } elseif (mb_strlen($message) < 10) {
            $errors[] = 'Message must be at least 10 characters.';
        } elseif (mb_strlen($message) > 5000) {
            $errors[] = 'Message is too long (max 5000 characters).';
        } elseif (!preg_match('/\p{L}/u', $message)) {
            $errors[] = 'Message must contain some text.';
        }

        if (preg_match_all('#https?://#i', $message) > 2) {
            $errors[] = 'Too many links in the message.';
        }

        if ($errors) {
            $_SESSION['errors']         = $errors;
            $_SESSION['old']            = compact('name', 'email', 'message');
            $_SESSION['contact_form_ts'] = time();
            View::redirect('contact');
        }

        // ---------- 5. Deliver ----------
        $to       = 'info@onlinewebhub.com';
        $siteName = config('app.name', 'OWH Time');
        $subject  = "New contact message from {$siteName}";

        $safeEmail = str_replace(["\r", "\n", '%0a', '%0d'], '', $email);
        $safeName  = str_replace(["\r", "\n"], '', $name);

        $body = "You received a new message from the contact form.\n\n"
            . "Name:    {$safeName}\n"
            . "Email:   {$safeEmail}\n"
            . "Time:    " . date('Y-m-d H:i:s T') . "\n"
            . "IP:      " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "\n"
            . "----------------------------------------\n\n"
            . $message . "\n";

        $headers = [
            'From'         => "{$siteName} <no-reply@onlinewebhub.com>",
            'Reply-To'     => "{$safeName} <{$safeEmail}>",
            'Content-Type' => 'text/plain; charset=UTF-8',
            'X-Mailer'     => 'PHP/' . PHP_VERSION,
        ];

        $headerLines = '';
        foreach ($headers as $k => $v) {
            $headerLines .= "{$k}: {$v}\r\n";
        }

        $sent = false;
        if (function_exists('mail')) {
            $sent = @mail($to, $subject, $body, $headerLines);
        }

        $logDir  = BASE_PATH . '/storage/logs';
        $logFile = $logDir . '/contact-' . date('Y-m-d') . '.log';
        if (is_dir($logDir) && is_writable($logDir)) {
            $entry = sprintf(
                "[%s] to=%s from=%s <%s> sent=%s ip=%s\n%s\n%s\n",
                date('c'),
                $to,
                $safeName,
                $safeEmail,
                $sent ? 'yes' : 'no',
                $_SERVER['REMOTE_ADDR'] ?? '-',
                str_repeat('-', 60),
                $message
            );
            @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
        }

        $_SESSION['flash'] = $sent
            ? 'Thank you. Your message has been sent — we\'ll reply within 1–2 business days.'
            : 'Your message was received, but delivery may be delayed. We\'ll follow up soon.';

        unset($_SESSION['contact_form_ts']);

        View::redirect('contact');
    }
}