<?php
declare(strict_types=1);
namespace App\Services;

use App\Libraries\Database;
use App\Helpers\Session;

final class AuthService
{
    private Database $db;

    public function __construct() { $this->db = Database::getInstance(); }

    public function attempt(string $email, string $password, bool $remember = false): bool
    {
        // Brute-force: check failed attempts
        if ($this->isLockedOut($email)) return false;

        $user = $this->db->fetch("SELECT * FROM users WHERE email = ? LIMIT 1", [$email]);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $this->recordFailedAttempt($email);
            return false;
        }
        if ((int)$user['is_active'] !== 1) return false;

        // Reset attempts & rotate session
        $this->clearAttempts($email);
        session_regenerate_id(true);
        Session::set('user', [
            'id'    => (int) $user['id'],
            'name'  => $user['name'],
            'email' => $user['email'],
            'role'  => $user['role'] ?? 'user',
        ]);
        Session::set('last_activity', time());

        $this->db->update('users', ['last_login_at' => date('Y-m-d H:i:s')], 'id = ?', [$user['id']]);

        if ($remember) $this->issueRememberToken((int)$user['id']);

        return true;
    }

    public function register(string $name, string $email, string $password): int
    {
        return $this->db->insert('users', [
            'name'          => $name,
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_ARGON2ID),
            'is_active'     => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    public function logout(): void
    {
        Session::forget('user');
        if (isset($_COOKIE['remember_token'])) {
            $this->db->delete('remember_tokens', 'token_hash = ?', [hash('sha256', $_COOKIE['remember_token'])]);
            setcookie('remember_token', '', time() - 3600, '/', '', config('app.session.secure'), true);
        }
        session_destroy();
    }

    // ---- Brute force lockout ----
    private function isLockedOut(string $email): bool
    {
        $row = $this->db->fetch(
            "SELECT COUNT(*) c FROM login_attempts
             WHERE email = ? AND success = 0 AND attempted_at > (NOW() - INTERVAL 15 MINUTE)",
            [$email]);
        return (int)($row['c'] ?? 0) >= 5;
    }
    private function recordFailedAttempt(string $email): void
    {
        $this->db->insert('login_attempts', [
            'email' => $email, 'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            'success' => 0, 'attempted_at' => date('Y-m-d H:i:s'),
        ]);
    }
    private function clearAttempts(string $email): void
    {
        $this->db->insert('login_attempts', [
            'email' => $email, 'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            'success' => 1, 'attempted_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function issueRememberToken(int $userId): void
    {
        $token = bin2hex(random_bytes(32));
        $this->db->insert('remember_tokens', [
            'user_id'    => $userId,
            'token_hash' => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', time() + 60 * 60 * 24 * 30),
        ]);
        setcookie('remember_token', $token, [
            'expires'  => time() + 60 * 60 * 24 * 30,
            'path'     => '/',
            'secure'   => config('app.session.secure'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}