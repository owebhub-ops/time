<?php
declare(strict_types=1);

/**
 * Standalone bootstrap for deployments without Composer.
 * - Registers PSR-4 autoloader for App\ namespace
 * - Loads .env into $_ENV / $_SERVER / getenv
 * - Loads global helper functions
 *
 * Order:  .env  →  helpers  →  (caller then requires config/*.php)
 */

// ─────────────────────────────────────────────────────────────
// 1) .env loader  (replaces vlucas/phpdotenv)
// ─────────────────────────────────────────────────────────────
(static function (): void {
    $envFile = dirname(__DIR__) . '/.env';
    if (!is_file($envFile) || !is_readable($envFile)) {
        return;
    }

    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $raw) {
        $line = trim($raw);

        // Skip blanks and comments
        if ($line === '' || $line[0] === '#') {
            continue;
        }

        // Strip optional "export " prefix
        if (str_starts_with($line, 'export ')) {
            $line = ltrim(substr($line, 7));
        }

        // Must be KEY=VALUE
        if (!str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);

        // Strip surrounding quotes (single or double)
        if (strlen($value) >= 2) {
            $first = $value[0];
            $last  = $value[-1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            } else {
                // Unquoted: strip inline "# comment"
                $hashPos = strpos($value, ' #');
                if ($hashPos !== false) {
                    $value = rtrim(substr($value, 0, $hashPos));
                }
            }
        }

        // Do not override variables already set by the server
        // (e.g. real environment variables in Docker/Kubernetes win over .env)
        if (array_key_exists($key, $_ENV) || array_key_exists($key, $_SERVER)) {
            continue;
        }

        $_ENV[$key]    = $value;
        $_SERVER[$key] = $value;
        putenv("{$key}={$value}");
    }
})();

// ─────────────────────────────────────────────────────────────
// 2) PSR-4 autoloader for App\*  (replaces composer autoload)
// ─────────────────────────────────────────────────────────────
spl_autoload_register(static function (string $class): void {
    $prefix  = 'App\\';
    $baseDir = dirname(__DIR__) . '/app/';

    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file     = $baseDir . str_replace('\\', '/', $relative) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

// ─────────────────────────────────────────────────────────────
// 3) Global helper functions (env(), config(), base_url(), ...)
// ─────────────────────────────────────────────────────────────
$helpers = dirname(__DIR__) . '/app/helpers/functions.php';
if (!is_file($helpers)) {
    http_response_code(500);
    exit('Bootstrap error: missing helper file at ' . htmlspecialchars($helpers, ENT_QUOTES, 'UTF-8'));
}
require_once $helpers;