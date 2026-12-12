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
$appName = config('app.name', 'MyPHPApp');
$debug   = (bool) config('app.debug', false);

// Session config with safe defaults
$sessionCfg = config('app.session', []) + [
    'name'     => 'phpsess_default',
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
        $baseUrl = rtrim((string) config('app.url', 'http://localhost'), '/');
        header('Link: <' . $baseUrl . '/llms.txt>; rel="alternate"; type="text/markdown"; title="LLMs.txt"');
        echo $markdownContent;
        exit;
    }
}

// Add Link header for llms.txt on all responses (RFC 8288)
$baseUrl = rtrim((string) config('app.url', 'http://localhost'), '/');
header('Link: <' . $baseUrl . '/llms.txt>; rel="alternate"; type="text/markdown"; title="LLMs.txt"', false);

/**
 * Return Markdown content for a given path, or null if not supported.
 */
function getMarkdownContent(string $path): ?string
{
    $baseUrl = rtrim((string) config('app.url', 'http://localhost'), '/');
    $siteName = config('app.name', 'OnlineWebHub Calculators');
    
    // Normalize path
    $path = '/' . ltrim($path, '/');
    
    switch ($path) {
        case '/':
        case '/index.php':
            return <<<MD
# $siteName

> Professional-grade calculators for finance, health, science and everyday decisions.
> Free to use, no accounts, no ads, no tracking. All calculations run in the browser.

$siteName is a free suite of 12 web-based calculators covering arithmetic, finance, health and date math. Every formula is documented and reviewed against primary sources. No sign-up is required, and no calculation inputs are stored on the server.

## Core pages

- [Home]($baseUrl/): Directory of all calculators with search.
- [About]($baseUrl/about): Who we are, why we built this, and our accuracy commitments.
- [Contact]($baseUrl/contact): Support form and info@onlinewebhub.com.
- [FAQ]($baseUrl/faq): Common questions about accuracy, privacy and usage.
- [Privacy Policy]($baseUrl/privacy): What we collect (very little) and why.
- [Terms of Service]($baseUrl/terms): Usage rules and disclaimers.
- [Cookie Policy]($baseUrl/cookies): The two cookies we set.

## Calculators

- [Basic Calculator]($baseUrl/calculator/basic): Addition, subtraction, multiplication, division.
- [Scientific Calculator]($baseUrl/calculator/scientific): Trigonometry, powers, logarithms, constants.
- [Percentage Calculator]($baseUrl/calculator/percentage): Percentages, increases, decreases, differences.
- [Loan / EMI Calculator]($baseUrl/calculator/loan): Monthly payment and total interest from principal, rate and term.
- [BMI Calculator]($baseUrl/calculator/bmi): Body Mass Index from height and weight, with WHO categories.
- [Age Calculator]($baseUrl/calculator/age): Exact age in years, months and days from a birth date.
- [Unit Converter]($baseUrl/calculator/unit): Length, weight, temperature conversions.
- [Currency Converter]($baseUrl/calculator/currency): Mock exchange rates between common currencies.
- [Date Difference]($baseUrl/calculator/date-diff): Days, weeks and months between two dates.
- [Tax Calculator]($baseUrl/calculator/tax): Compute tax on price or salary.
- [Tip Splitter]($baseUrl/calculator/tip): Split a bill and tip across people.
- [GPA Calculator]($baseUrl/calculator/gpa): Weighted GPA from grades and credits.

## Contact

- Email: info@onlinewebhub.com
- Phone: +1-555-0123
- Website: $baseUrl
- Response time: 1–2 business days

## Optional

- [Source notes]($baseUrl/about): Each calculator's formula and source are documented on its page.
- [Sitemap]($baseUrl/sitemap.xml): Full URL list.
MD;

        case '/about':
            return <<<MD
# About $siteName

> Independent, ad-free calculators with transparent formulas. Learn our accuracy standards, privacy stance and how the suite is built.

## Why we built this

Most online calculators are cluttered with ads, trackers, and opaque formulas. We wanted a clean, fast, and trustworthy alternative — calculators that show their work.

## Our commitments

- **Accuracy**: Every formula is documented and reviewed against primary sources (ISO, IEEE, WHO, IRS, etc.).
- **Privacy**: No accounts, no tracking, no calculation data stored on our servers. All math runs in your browser.
- **Transparency**: Source notes and assumptions are linked from each calculator page.
- **Accessibility**: Semantic HTML, keyboard navigation, and WCAG AA contrast.

## The team

$siteName is built and maintained by a small team of engineers and domain experts. We're not a VC-backed startup — we're a sustainable, independent project.

## Contact

- Email: info@onlinewebhub.com
- Phone: +1-555-0123
- Website: $baseUrl
MD;

        case '/contact':
            return <<<MD
# Contact Us — Support & Feedback

> Questions about a calculator, a wrong result, or a partnership idea? Email info@onlinewebhub.com — we reply within 1–2 business days.

## Get in touch

**Email**: [info@onlinewebhub.com](mailto:info@onlinewebhub.com)  
**Phone**: [+1-555-0123](tel:+1-555-0123)  
**Website**: [$baseUrl]($baseUrl)

**Support hours**: Mon–Fri, 9am–6pm UTC  
**Response time**: 1–2 business days

## Contact form

Visit [$baseUrl/contact]($baseUrl/contact) to send us a message directly.

## Common inquiries

- **Bug reports**: Include the calculator name, inputs used, expected vs actual result.
- **Feature requests**: Tell us what calculator or feature you'd like to see.
- **Partnerships**: We're open to educational and non-profit collaborations.
- **Accuracy questions**: Each calculator page links to its source notes.
MD;

        default:
            return null;
    }
}

// Routing
$router = new Router();
require BASE_PATH . '/config/routes.php';
$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);