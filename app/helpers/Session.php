<?php
declare(strict_types=1);
namespace App\Helpers;

final class Session
{
    public static function set(string $key, mixed $value): void { $_SESSION[$key] = $value; }
    public static function get(string $key, mixed $default = null): mixed { return $_SESSION[$key] ?? $default; }
    public static function forget(string $key): void { unset($_SESSION[$key]); }
    public static function has(string $key): bool { return isset($_SESSION[$key]); }

    public static function flash(string $type, string $msg): void
    {
        $_SESSION['_flash'][$type] = $msg;
    }
    public static function getFlash(): array
    {
        $f = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $f;
    }

    // ---- CSRF ----
    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }
    public static function verifyCsrf(?string $token): bool
    {
        return !empty($token) && hash_equals($_SESSION['_csrf'] ?? '', $token);
    }
}