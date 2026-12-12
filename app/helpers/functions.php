<?php
declare(strict_types=1);

/**
 * Read env variable with fallback + type casting
 */
if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if ($value === false || $value === null) return $default;

        return match (strtolower((string)$value)) {
            'true', '(true)'   => true,
            'false', '(false)' => false,
            'null', '(null)'   => null,
            'empty', '(empty)' => '',
            default            => $value,
        };
    }
}

/**
 * Load a config file value via dot notation: config('app.name')
 */
function config(string $key, mixed $default = null): mixed
{
    static $cache = [];
    [$file, $path] = array_pad(explode('.', $key, 2), 2, null);

    if (!isset($cache[$file])) {
        // Robust: prefer BASE_PATH constant, fall back to walking up
        $root = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
        $cfg  = $root . "/config/{$file}.php";
        $cache[$file] = is_file($cfg) ? require $cfg : [];
    }
    if ($path === null) return $cache[$file] ?: $default;

    $value = $cache[$file];
    foreach (explode('.', $path) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) return $default;
        $value = $value[$segment];
    }
    return $value;
}

/** Base URL for links */
if (!function_exists('base_url')) {
    function base_url(string $path = ''): string
    {
        $base = rtrim((string) config('app.url', env('APP_URL', 'http://localhost')), '/');
        return $base . ($path ? '/' . ltrim($path, '/') : '');
    }
}

/** Asset URL (public/assets) */
if (!function_exists('asset_url')) {
    function asset_url(string $path): string
    {
        return base_url('public/assets/' . ltrim($path, '/'));
    }
}

/** Escape output for HTML (shortcut used across every view) */
if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/** Hidden CSRF field for forms */
if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(\App\Helpers\Session::csrfToken()) . '">';
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return \App\Helpers\Session::csrfToken();
    }
}

/** Verify a CSRF token taken from POST body or the X-CSRF-Token header */
if (!function_exists('csrf_verify')) {
    function csrf_verify(?string $token = null): bool
    {
        $token ??= $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        return \App\Helpers\Session::verifyCsrf(is_string($token) ? $token : null);
    }
}

/** Currently authenticated user (session array) or null */
if (!function_exists('auth_user')) {
    function auth_user(): ?array
    {
        $u = $_SESSION['user'] ?? null;
        return is_array($u) ? $u : null;
    }
}

/** Old form input after a redirect-back */
if (!function_exists('old')) {
    function old(string $key, string $default = ''): string
    {
        return (string) ($_SESSION['old'][$key] ?? $default);
    }
}