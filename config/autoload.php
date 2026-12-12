<?php
declare(strict_types=1);

/**
 * Standalone bootstrap — replaces Composer's vendor/autoload.php.
 * Case-insensitive PSR-4 autoloader: works with app/libraries/ OR app/Libraries/.
 *
 * Order:  .env  →  case-insensitive autoloader  →  helper functions
 */

// ─────────────────────────────────────────────────────────────
// 1) .env loader
// ─────────────────────────────────────────────────────────────
(static function (): void {
    $envFile = dirname(__DIR__) . '/.env';
    if (!is_file($envFile) || !is_readable($envFile)) {
        return;
    }

    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) return;

    foreach ($lines as $raw) {
        $line = trim($raw);
        if ($line === '' || $line[0] === '#') continue;

        if (str_starts_with($line, 'export ')) {
            $line = ltrim(substr($line, 7));
        }
        if (!str_contains($line, '=')) continue;

        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);

        if (strlen($value) >= 2) {
            $first = $value[0];
            $last  = $value[-1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            } else {
                $hashPos = strpos($value, ' #');
                if ($hashPos !== false) {
                    $value = rtrim(substr($value, 0, $hashPos));
                }
            }
        }

        if (array_key_exists($key, $_ENV) || array_key_exists($key, $_SERVER)) {
            continue;
        }

        $_ENV[$key]    = $value;
        $_SERVER[$key] = $value;
        putenv("{$key}={$value}");
    }
})();

// ─────────────────────────────────────────────────────────────
// 2) Case-insensitive PSR-4 autoloader for App\*
// ─────────────────────────────────────────────────────────────
spl_autoload_register(static function (string $class): void {
    $prefix  = 'App\\';
    $baseDir = dirname(__DIR__) . '/app/';

    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $segments = explode('\\', $relative);

    // ── Fast path: exact-case match ────────────────────────
    $exact = $baseDir . str_replace('\\', '/', $relative) . '.php';
    if (is_file($exact)) {
        require $exact;
        return;
    }

    // ── Slow path: case-insensitive segment-by-segment scan ─
    // Looks inside app/ for a directory matching each namespace
    // segment regardless of case, then inside that for the class
    // file (also case-insensitive).
    $currentDir = rtrim($baseDir, '/\\');
    foreach ($segments as $i => $segment) {
        $isLast   = ($i === count($segments) - 1);
        $resolved = null;

        // Directory segment (all but last) — find case-insensitive match
        $entries = @scandir($currentDir);
        if ($entries === false) {
            return;
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            if ($isLast) {
                // Last segment: find the .php file
                $entryNoExt = pathinfo($entry, PATHINFO_FILENAME);
                $entryExt   = pathinfo($entry, PATHINFO_EXTENSION);
                if ($entryExt === 'php' && strcasecmp($entryNoExt, $segment) === 0) {
                    $resolved = $currentDir . '/' . $entry;
                    break;
                }
            } else {
                // Intermediate: find the subdirectory
                $candidate = $currentDir . '/' . $entry;
                if (is_dir($candidate) && strcasecmp($entry, $segment) === 0) {
                    $resolved = $candidate;
                    break;
                }
            }
        }

        if ($resolved === null) {
            return; // No case-insensitive match → let next autoloader try
        }

        if ($isLast) {
            require $resolved;
            return;
        }

        $currentDir = $resolved;
    }
});

// ─────────────────────────────────────────────────────────────
// 3) Global helper functions
// ─────────────────────────────────────────────────────────────
$helpersCandidates = [
    dirname(__DIR__) . '/app/Helpers/functions.php',
    dirname(__DIR__) . '/app/helpers/functions.php',
];

foreach ($helpersCandidates as $helpers) {
    if (is_file($helpers)) {
        require_once $helpers;
        return;   // stop after first success
    }
}

http_response_code(500);
exit('Bootstrap error: app/Helpers/functions.php not found (tried Helpers/ and helpers/)');