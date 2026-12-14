<?php
/** @var string $content */
/** @var string|null $title */
/** @var string|null $metaDescription */
/** @var string|null $metaKeywords */
/** @var string|null $canonical */
/** @var string|null $robots */
/** @var string|null $ogType */
/** @var string|null $ogImage */
/** @var string|null $ogImageAlt */
/** @var array|null  $jsonLd */

$siteName = config('app.name', 'OWH Time');
$appUrl = rtrim((string) config('app.url', base_url('/')), '/');

$pageTitle = isset($title) && $title !== '' ? $title : $siteName . ' — Every timezone. Every meeting. One click.';
if (!str_contains($pageTitle, $siteName) && isset($title) && $title !== '') {
    $pageTitle .= ' — ' . $siteName;
}

$desc = $metaDescription
    ?? config('seo.default_description', 'World clock, timezone converter and meeting planner for distributed teams.');

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
// Strip a possible subfolder base (e.g. /time/) for active-link + canonical logic.
$scriptBase = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
if ($scriptBase !== '/' && $scriptBase !== '.' && str_starts_with($currentPath, $scriptBase)) {
    $currentPath = substr($currentPath, strlen($scriptBase)) ?: '/';
}
$canonUrl = $canonical ?? $appUrl . $currentPath;

$ogImg = $ogImage ?? asset_url(config('seo.default_og_image', 'images/og-default.png'));
$ogImgAlt = $ogImageAlt ?? $pageTitle;
$ogT = $ogType ?? 'website';
$robotsTxt = $robots ?? 'index, follow';

$twitterHandle = config('seo.twitter_handle', '');
$locale = str_replace('_', '-', (string) config('app.locale', 'en_US'));
$lang = strtolower(substr($locale, 0, 2));

$isActive = static function (string $path) use ($currentPath): bool {
    $path = '/' . trim($path, '/');
    if ($path === '/') {
        return $currentPath === '/';
    }
    return $currentPath === $path || str_starts_with($currentPath, $path . '/');
};

$orgId = $appUrl . '/#organization';
$orgEmail = (string) config('seo.organization_email', 'info@onlinewebhub.com');
$sameAs = array_values(array_filter((array) config('seo.same_as', ['https://onlinewebhub.com/'])));

$graph = [
    [
        '@type' => 'Organization',
        '@id' => $orgId,
        'name' => $siteName,
        'alternateName' => 'OnlineWebHub',
        'url' => $appUrl . '/',
        'logo' => [
            '@type' => 'ImageObject',
            'url' => asset_url('images/android-chrome-512x512.png'),
            'width' => 512,
            'height' => 512,
        ],
        'email' => $orgEmail,
        'contactPoint' => [[
            '@type' => 'ContactPoint',
            'contactType' => 'customer support',
            'email' => $orgEmail,
            'url' => base_url('contact'),
            'availableLanguage' => ['en'],
        ]],
        'sameAs' => $sameAs,
        'knowsAbout' => ['World clock', 'Timezone conversion', 'Meeting planning', 'Daylight saving time', 'IANA timezone database'],
    ],
    [
        '@type' => 'WebSite',
        '@id' => $appUrl . '/#website',
        'url' => $appUrl . '/',
        'name' => $siteName,
        'description' => $desc,
        'inLanguage' => $lang,
        'publisher' => ['@id' => $orgId],
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => base_url('search') . '?q={search_term_string}',
            'query-input' => 'required name=search_term_string',
        ],
    ],
    [
        '@type' => 'WebPage',
        '@id' => $canonUrl . '#webpage',
        'url' => $canonUrl,
        'name' => $pageTitle,
        'description' => $desc,
        'inLanguage' => $lang,
        'isPartOf' => ['@id' => $appUrl . '/#website'],
        'about' => ['@id' => $orgId],
    ],
];

$graphIndexById = [];
foreach ($graph as $i => $node) {
    if (!empty($node['@id']) && is_string($node['@id'])) {
        $graphIndexById[$node['@id']] = $i;
    }
}
$pageNodes = [];
if (!empty($jsonLd) && is_array($jsonLd)) {
    if (isset($jsonLd['@graph']) && is_array($jsonLd['@graph'])) {
        $pageNodes = $jsonLd['@graph'];
    } elseif (isset($jsonLd['@type'])) {
        $pageNodes = [$jsonLd];
    }
}
foreach ($pageNodes as $node) {
    if (!is_array($node)) {
        continue;
    }
    $nodeId = isset($node['@id']) && is_string($node['@id']) ? $node['@id'] : null;
    if ($nodeId !== null && isset($graphIndexById[$nodeId])) {
        $existingIdx = $graphIndexById[$nodeId];
        if (($graph[$existingIdx]['@type'] ?? null) === 'WebPage' && ($node['@type'] ?? null) !== 'WebPage') {
            $graph[$existingIdx] = $node;
        }
        continue;
    }
    if ($nodeId !== null) {
        $graphIndexById[$nodeId] = count($graph);
    }
    $graph[] = $node;
}
$structuredData = ['@context' => 'https://schema.org', '@graph' => $graph];

$authUser = auth_user();
$flashBag = \App\Helpers\Session::getFlash();
if (!empty($_SESSION['flash'])) {
    $flashBag['success'] = (string) $_SESSION['flash'];
    unset($_SESSION['flash']);
}

$cssVersion = '2026-12-12-time3';
?>
<!doctype html>
<html lang="<?= e($lang) ?>" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">

    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($desc) ?>">
    <?php if (!empty($metaKeywords)): ?>
        <meta name="keywords" content="<?= e($metaKeywords) ?>">
    <?php endif; ?>
    <meta name="robots" content="<?= e($robotsTxt) ?>">
    <link rel="canonical" href="<?= e($canonUrl) ?>">
    <meta name="theme-color" content="#4f46e5">
    <meta name="author" content="<?= e($siteName) ?>">

    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta property="og:type" content="<?= e($ogT) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($desc) ?>">
    <meta property="og:url" content="<?= e($canonUrl) ?>">
    <meta property="og:image" content="<?= e($ogImg) ?>">
    <meta property="og:image:alt" content="<?= e($ogImgAlt) ?>">
    <meta property="og:locale" content="<?= e($locale) ?>">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($pageTitle) ?>">
    <meta name="twitter:description" content="<?= e($desc) ?>">
    <meta name="twitter:image" content="<?= e($ogImg) ?>">
    <?php if ($twitterHandle): ?>
        <meta name="twitter:creator" content="<?= e($twitterHandle) ?>">
    <?php endif; ?>

    <script type="application/ld+json"><?= json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= asset_url('css/app.css') ?>?v=<?= $cssVersion ?>">
    <link rel="stylesheet" href="<?= asset_url('css/time.css') ?>?v=<?= $cssVersion ?>">

    <link rel="icon" href="<?= asset_url('images/favicon.ico') ?>" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= asset_url('images/favicon-32x32.png') ?>">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= asset_url('images/favicon-16x16.png') ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= asset_url('images/apple-touch-icon.png') ?>">
    <link rel="manifest" href="<?= asset_url('images/site.webmanifest') ?>">
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-3584384822563781"
     crossorigin="anonymous"></script>
</head>

<body data-base-url="<?= e(rtrim(base_url('/'), '/')) ?>">
    <a class="skip-link" href="#main">Skip to main content</a>

    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="<?= base_url('/') ?>" aria-label="<?= e($siteName) ?> home">
                <span class="brand-mark" aria-hidden="true"><i class="fa-solid fa-clock" aria-hidden="true"></i></span>
                <span class="brand-text">
                    <span class="brand-name"><?= e($siteName) ?></span>
                    <span class="brand-tag">Every timezone. One click.</span>
                </span>
            </a>

            <input type="checkbox" id="nav-toggle" class="nav-toggle" hidden>
            <label for="nav-toggle" class="nav-burger" aria-label="Toggle menu" aria-controls="site-nav" aria-expanded="false">
                <span></span><span></span><span></span>
            </label>

            <nav class="site-nav" id="site-nav" aria-label="Primary">
                <a href="<?= base_url('/') ?>" class="nav-link <?= $isActive('/') ? 'active' : '' ?>" <?= $isActive('/') ? 'aria-current="page"' : '' ?>><i class="fa-solid fa-globe" aria-hidden="true"></i> World Clock</a>
                <a href="<?= base_url('convert') ?>" class="nav-link <?= $isActive('/convert') ? 'active' : '' ?>" <?= $isActive('/convert') ? 'aria-current="page"' : '' ?>><i class="fa-solid fa-right-left" aria-hidden="true"></i> Convert</a>
                <a href="<?= base_url('plan') ?>" class="nav-link <?= $isActive('/plan') ? 'active' : '' ?>" <?= $isActive('/plan') ? 'aria-current="page"' : '' ?>><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Plan</a>
                <a href="<?= base_url('cities') ?>" class="nav-link <?= $isActive('/cities') || $isActive('/city') || $isActive('/timezone') ? 'active' : '' ?>"><i class="fa-solid fa-city" aria-hidden="true"></i> Cities</a>
                <a href="<?= base_url('search') ?>" class="nav-link <?= $isActive('/search') ? 'active' : '' ?>"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Search</a>
                <div class="nav-mobile-extra">
                    <?php if ($authUser): ?>
                        <a href="<?= base_url('account') ?>" class="nav-link">Account (<?= e($authUser['name'] ?? $authUser['email'] ?? '') ?>)</a>
                    <?php else: ?>
                        <a href="<?= base_url('login') ?>" class="nav-link">Log in</a>
                        <a href="<?= base_url('register') ?>" class="nav-link">Create account</a>
                    <?php endif; ?>
                </div>
            </nav>

            <div class="header-actions">
                <button type="button" class="icon-btn" data-theme-toggle title="Toggle theme" aria-label="Toggle color theme">
                    <i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i>
                </button>
                <?php if ($authUser): ?>
                    <a href="<?= base_url('account') ?>" class="btn btn-primary btn-sm"><?= e($authUser['name'] ?? 'Account') ?></a>
                    <form method="post" action="<?= base_url('logout') ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-ghost">Log out</button>
                    </form>
                <?php else: ?>
                    <a href="<?= base_url('login') ?>" class="btn btn-sm btn-ghost">Log in</a>
                    <a href="<?= base_url('register') ?>" class="btn btn-primary btn-sm">Get started</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="site-main" id="main" tabindex="-1">
        <?php foreach ($flashBag as $type => $msg): ?>
            <div class="container"><div class="alert alert-<?= e($type === 'error' ? 'danger' : $type) ?>" role="status"><?= e((string) $msg) ?></div></div>
        <?php endforeach; ?>
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <a class="brand" href="<?= base_url('/') ?>">
                        <span class="brand-mark" aria-hidden="true"><i class="fa-solid fa-clock" aria-hidden="true"></i></span>
                        <span class="brand-name"><?= e($siteName) ?></span>
                    </a>
                    <p class="footer-tagline">Every timezone. Every meeting. One click. DST-correct world clocks, conversion and meeting planning for global teams.</p>
                    <p class="footer-contact"><i class="fa-solid fa-envelope" aria-hidden="true"></i> <a href="mailto:<?= e($orgEmail) ?>"><?= e($orgEmail) ?></a></p>
                </div>
                <div class="footer-col">
                    <h4>Product</h4>
                    <ul>
                        <li><a href="<?= base_url('/') ?>">World Clock</a></li>
                        <li><a href="<?= base_url('convert') ?>">Timezone Converter</a></li>
                        <li><a href="<?= base_url('plan') ?>">Meeting Planner</a></li>
                        <li><a href="<?= base_url('cities') ?>">City Directory</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Popular</h4>
                    <ul>
                        <li><a href="<?= base_url('city/tokyo') ?>">Time in Tokyo</a></li>
                        <li><a href="<?= base_url('city/new-york') ?>">Time in New York</a></li>
                        <li><a href="<?= base_url('city/london') ?>">Time in London</a></li>
                        <li><a href="<?= base_url('city/delhi') ?>">Time in Delhi</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Company</h4>
                    <ul>
                        <li><a href="<?= base_url('about') ?>">About</a></li>
                        <li><a href="<?= base_url('contact') ?>">Contact</a></li>
                        <li><a href="<?= base_url('faq') ?>">FAQ</a></li>
                        <li><a href="<?= base_url('privacy') ?>">Privacy</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> <?= e($siteName) ?>. All times computed with the IANA timezone database.</p>
                <nav class="footer-legal" aria-label="Legal">
                    <a href="<?= base_url('privacy') ?>">Privacy Policy</a>
                    <a href="<?= base_url('terms') ?>">Terms of Service</a>
                    <a href="<?= base_url('cookies') ?>">Cookie Policy</a>
                </nav>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js" defer></script>
    <script src="<?= asset_url('js/app.js') ?>?v=<?= $cssVersion ?>" defer></script>
    <script src="<?= asset_url('js/time-app.js') ?>?v=<?= $cssVersion ?>" defer></script>
    <script src="<?= asset_url('js/clock.js') ?>?v=<?= $cssVersion ?>" defer></script>
    <script src="<?= asset_url('js/converter.js') ?>?v=<?= $cssVersion ?>" defer></script>
    <script src="<?= asset_url('js/planner.js') ?>?v=<?= $cssVersion ?>" defer></script>
    <script src="<?= asset_url('js/webmcp.js') ?>?v=<?= $cssVersion ?>" defer></script>
</body>
</html>
