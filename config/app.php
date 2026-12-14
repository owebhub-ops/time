<?php
declare(strict_types=1);

$appName = env('APP_NAME', 'OWH Time');

// ── APP_KEY handling ────────────────────────────────────────────
// Accepts two formats:
//   1.  base64:<44-char base64>   ← recommended (32 random bytes)
//   2.  <64-char hex>             ← legacy
// Empty key is allowed in local/dev (forgot to set .env), but
// FORBIDDEN in production — we fail fast instead of shipping weak crypto.
$rawKey    = (string) env('APP_KEY', 'base64:owhtimeabcd1234efgh5678ijkl9012mnop3456qrst7890uvwx1234yzab5678cdef9012ghij');
$decodedKey = null;

if ($rawKey !== '') {
    if (str_starts_with($rawKey, 'base64:')) {
        $decoded = base64_decode(substr($rawKey, 7), true);
        if ($decoded === false || strlen($decoded) < 32) {
            throw new RuntimeException(
                'APP_KEY is invalid: base64 value must decode to at least 32 bytes.'
            );
        }
        $decodedKey = $decoded;
    } elseif (preg_match('/^[0-9a-fA-F]{64}$/', $rawKey)) {
        $decodedKey = hex2bin($rawKey);
    } else {
        throw new RuntimeException(
            'APP_KEY is malformed: expected "base64:<value>" or 64-char hex.'
        );
    }
} elseif (env('APP_ENV', 'production') === 'production') {
    throw new RuntimeException(
        'APP_KEY is not set. Generate one with: '
        . 'php -r "echo \'base64:\'.base64_encode(random_bytes(32));"'
    );
}

return [
    'name'     => $appName,
    'env'      => env('APP_ENV', 'production'),
    'debug'    => (bool) env('APP_DEBUG', false),
    'url'      => rtrim((string) env('APP_URL', 'http://localhost'), '/'),
    'key'      => $rawKey,          // raw string, for reference/logging
    'key_raw'  => $decodedKey,      // decoded 32-byte binary — use THIS for crypto
    'timezone' => env('APP_TIMEZONE', 'UTC'),
    'locale'   => env('APP_LOCALE', 'en'),

    'session' => [
        'lifetime' => (int) env('SESSION_LIFETIME', 120),
        'secure'   => (bool) env('SESSION_SECURE', false),
        'samesite' => (string) env('SESSION_SAMESITE', 'Lax'),
        'name'     => 'phpsess_' . substr(hash('sha256', $appName), 0, 8),
    ],

    'seo' => [
        'site_name'           => $appName,
        'default_title'       => $appName,
        'default_description' => 'Professional-grade calculators for finance, health, science and everyday decisions.',
        'default_og_image'    => 'images/og-default.png',
        'twitter_handle'      => (string) env('SEO_TWITTER', ''),
        'organization_email'  => (string) env('SEO_ORG_EMAIL', 'info@onlinewebhub.com'),
        'same_as'             => ['https://onlinewebhub.com/'],
        'canonical_base'      => rtrim((string) env('APP_URL', 'http://localhost'), '/'),
        'robots'              => env('APP_ENV', 'production') === 'production'
                                    ? 'index,follow'
                                    : 'noindex,nofollow',
    ],

    'upload' => [
        'path'     => env('UPLOAD_PATH', 'storage/uploads'),
        'max_size' => (int) env('UPLOAD_MAX_SIZE', 5_242_880),
        'allowed'  => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'],
    ],
];