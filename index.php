<?php
declare(strict_types=1);

use App\Libraries\Router;

define('BASE_PATH', __DIR__);

// 1) Standalone bootstrap: .env + PSR-4 autoloader + helper functions
require_once BASE_PATH . '/config/autoload.php';

// 2) Load application config
$appConfig = require BASE_PATH . '/config/app.php';

// 3) Load remaining config
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/config/constants.php';

// Bootstrap values
$appName = config('app.name', 'Time.OnlineWebHub');
$debug   = (bool) config('app.debug', false);

// Session config with safe defaults
$sessionCfg = config('app.session', []) + [
    'name'     => 'phpsess_timehub',
    'lifetime' => 120,
    'secure'   => false,
];

// Session hardening
$lifetimeSeconds = (int) $sessionCfg['lifetime'] * 60;
ini_set('session.gc_maxlifetime', (string) $lifetimeSeconds);
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

session_name($sessionCfg['name']);
session_set_cookie_params([
    'lifetime' => $lifetimeSeconds,
    'path'     => '/',
    'secure'   => (bool) $sessionCfg['secure'],
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

date_default_timezone_set((string) config('app.timezone', 'UTC'));
error_reporting($debug ? E_ALL : 0);
ini_set('display_errors', $debug ? '1' : '0');

// Global exception handler
set_exception_handler(function (\Throwable $e) use ($debug) {
    error_log('[APP ERROR] ' . $e->getMessage() . "\n" . $e->getTraceAsString());
    http_response_code(500);

    if ($debug) {
        echo '<pre>'
            . htmlspecialchars($e->getMessage())
            . "\n\n"
            . htmlspecialchars($e->getTraceAsString())
            . '</pre>';
    } else {
        $view = BASE_PATH . '/app/views/errors/500.php';
        if (is_file($view)) {
            require $view;
        } else {
            echo '500 — Internal Server Error';
        }
    }
});

// Content negotiation: serve Markdown when Accept: text/markdown
$accept = $_SERVER['HTTP_ACCEPT'] ?? '';
if (str_contains($accept, 'text/markdown')) {
    $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($requestUri, PHP_URL_PATH) ?: '/';

    $markdownContent = getMarkdownContent($path);
    if ($markdownContent !== null) {
        header('Content-Type: text/markdown; charset=utf-8');
        header('Vary: Accept');
        // Link header for llms.txt (RFC 8288)
        $baseUrl = rtrim((string) config('app.url', 'https://time.onlinewebhub.com'), '/');
        header('Link: <' . $baseUrl . '/llms.txt>; rel="alternate"; type="text/markdown"; title="LLMs.txt"');
        echo $markdownContent;
        exit;
    }
}

// Add Link header for llms.txt on all responses (RFC 8288)
$baseUrl = rtrim((string) config('app.url', 'https://time.onlinewebhub.com'), '/');
header('Link: <' . $baseUrl . '/llms.txt>; rel="alternate"; type="text/markdown"; title="LLMs.txt"', false);

/**
 * Return Markdown content for a given path, or null if not supported.
 */
function getMarkdownContent(string $path): ?string
{
    $baseUrl  = rtrim((string) config('app.url', 'https://time.onlinewebhub.com'), '/');
    $siteName = config('app.name', 'Time.OnlineWebHub');

    // Normalize path
    $path = '/' . ltrim($path, '/');

    switch ($path) {
        case '/':
        case '/index.php':
            return <<<MD
# $siteName

> DST-correct world clocks, timezone conversion and meeting planning for global teams.
> Free to use, no account required, no ads. Every result is computed with the IANA timezone database.

$siteName is a focused suite of time utilities. Convert any local datetime between IANA timezones with shareable permalinks, compare live clocks in 320 cities, and find meeting times that fall inside business hours everywhere. DST spring-forward gaps and fall-back folds are detected and flagged, never guessed with fixed offsets. Optional free accounts sync saved clocks and meeting plans across devices.

## Core pages

- [Home]($baseUrl/): Directory of all time tools with search.
- [About]($baseUrl/about): Who we are and our accuracy commitments.
- [Contact]($baseUrl/contact): Support form and info@onlinewebhub.com.
- [FAQ]($baseUrl/faq): Common questions about accuracy, DST and privacy.
- [Privacy Policy]($baseUrl/privacy): What we collect (very little) and why.
- [Terms of Service]($baseUrl/terms): Usage rules and disclaimers.
- [Cookie Policy]($baseUrl/cookies): The two cookies we set.

## Time tools

- [World Clock]($baseUrl/): Live time in Tokyo, London, New York, Delhi, Sydney and any city you add.
- [Time Zone Converter]($baseUrl/convert): Convert a local datetime between any IANA timezones; shareable permalinks.
- [Meeting Planner]($baseUrl/plan): 24-hour business-hours overlap grid for 2–8 cities, with the 3 best slots.
- [City Directory]($baseUrl/cities): 320 cities with current time, UTC offset and DST status.
- [City pages]($baseUrl/city/tokyo): Live time, next DST change, sunrise/sunset and popular conversions per city.
- [Timezone pages]($baseUrl/timezone/Asia/Tokyo): Current time, offset, DST schedule and abbreviations per IANA zone.
- [Search]($baseUrl/search?q=tokyo): Search cities and timezones.
- [JSON API]($baseUrl/api/v1/now?tz=Asia/Tokyo): /api/v1/now, /convert, /cities, /planner, /timezones (rate-limited).

## Contact

- Email: info@onlinewebhub.com
- Website: $baseUrl

## Optional

- [Source notes]($baseUrl/about): Each tool's formula and time zone data source are documented on its page.
- [Sitemap]($baseUrl/sitemap.xml): Full URL list.
MD;

        case '/about':
            return <<<MD
# About $siteName

> Independent, ad-free time tools with transparent methods. Learn our accuracy standards, privacy stance and how the suite is built.

## Why we built this

Most online time converters are cluttered with ads, trackers, and opaque logic. We wanted a clean, fast, and trustworthy alternative — tools that show their work and cite the IANA time zone database.

## Our commitments

- **Accuracy**: Time zone data is sourced from the IANA tz database and refreshed on each release. Date math follows ISO-8601 where applicable.
- **Privacy**: Optional accounts only; guest tools need no sign-up and store nothing server-side. IPs in event logs are HMAC-hashed.
- **Transparency**: Source notes and assumptions are linked from each tool page.
- **Accessibility**: Semantic HTML, keyboard navigation, and WCAG AA contrast.

## The team

$siteName is built and maintained by a small team of engineers and time-keeping enthusiasts. We're an independent, sustainable project.

## Contact

- Email: info@onlinewebhub.com
- Website: $baseUrl
MD;

        case '/contact':
            return <<<MD
# Contact Us — Support & Feedback

> Questions about a time tool, a wrong result, or a partnership idea? Email info@onlinewebhub.com — we reply within 1–2 business days.

## Get in touch

**Email**: [info@onlinewebhub.com](mailto:info@onlinewebhub.com)  
**Website**: [$baseUrl]($baseUrl)

**Support hours**: Mon–Fri, 9am–6pm UTC  
**Response time**: 1–2 business days

## Contact form

Visit [$baseUrl/contact]($baseUrl/contact) to send us a message directly.

## Common inquiries

- **Bug reports**: Include the tool name, inputs used, your time zone, and expected vs actual result.
- **Feature requests**: Tell us what time tool or feature you'd like to see.
- **Partnerships**: We're open to educational and non-profit collaborations.
- **Accuracy questions**: Each tool page links to its source notes.
MD;

        default:
            return null;
    }
}

// Routing
$router = new Router();
require BASE_PATH . '/config/routes.php';
$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);