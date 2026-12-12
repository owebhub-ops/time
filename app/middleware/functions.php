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
if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        static $cache = [];
        [$file, $path] = array_pad(explode('.', $key, 2), 2, null);

        if (!isset($cache[$file])) {
            $cfg = dirname(__DIR__, 2) . "/config/{$file}.php";
            $cache[$file] = file_exists($cfg) ? require $cfg : [];
        }

        if ($path === null) return $cache[$file] ?: $default;

        $value = $cache[$file];
        foreach (explode('.', $path) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) return $default;
            $value = $value[$segment];
        }
        return $value;
    }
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
        return base_url('assets/' . ltrim($path, '/'));
    }
}