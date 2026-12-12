<?php
declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Helpers\Session;
use App\Libraries\Database;
use Throwable;

final class ForgotPasswordController extends BaseController
{
    public function show(): string
    {
        return $this->view('auth/forgot', [
            'errors' => $_SESSION['errors'] ?? [],
            'flash'  => Session::getFlash(),
            'title' => 'Forgot password — OWH Time',
            'metaDescription' => 'Request a password reset link for your OWH Time account.',
            'canonical' => base_url('forgot-password'),
            'robots' => 'noindex,follow',
        ]);
    }

    public function send(): void
    {
        if (!$this->csrfOk()) {
            http_response_code(419);
            Session::flash('error', 'Session expired — please try again.');
            $this->redirect('forgot-password');
        }
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));

        try {
            $db = Database::getInstance();
            $db->delete('password_resets', 'email = ?', [$email]);
            $user = $db->fetch('SELECT id FROM users WHERE email = ? LIMIT 1', [$email]);
            if ($user !== null) {
                $token = bin2hex(random_bytes(32));
                $db->insert('password_resets', [
                    'email'      => $email,
                    'token_hash' => hash('sha256', $token),
                    'expires_at' => date('Y-m-d H:i:s', time() + 3600),
                ]);
                $link = base_url('reset/' . $token);
                @mail($email, 'Reset your OWH Time password', "Reset link (valid 1 hour): {$link}\n");
                if ((bool) config('app.debug', false)) {
                    @file_put_contents(BASE_PATH . '/storage/logs/mail.log', "[reset] to={$email} link={$link}\n", FILE_APPEND);
                }
            }
        } catch (Throwable) {
            // Never reveal whether the email exists.
        }

        Session::flash('success', 'If that email has an account, a reset link is on its way (logged to storage/logs/mail.log in local dev).');
        $this->redirect('forgot-password');
    }

    public function showReset(string $token): string
    {
        return $this->view('auth/reset', [
            'token'  => $token,
            'errors' => $_SESSION['errors'] ?? [],
            'flash'  => Session::getFlash(),
            'title' => 'Reset password — OWH Time',
            'metaDescription' => 'Choose a new password for your OWH Time account.',
            'canonical' => base_url('reset/' . $token),
            'robots' => 'noindex,follow',
        ]);
    }

    public function reset(string $token): void
    {
        if (!$this->csrfOk()) {
            http_response_code(419);
            Session::flash('error', 'Session expired — please try again.');
            $this->redirect('reset/' . $token);
        }
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');
        if (strlen($password) < 10 || $password !== $confirmation) {
            $_SESSION['errors'] = ['Password must be at least 10 characters and match its confirmation.'];
            $this->redirect('reset/' . $token);
        }

        try {
            $db = Database::getInstance();
            $row = $db->fetch('SELECT * FROM password_resets WHERE token_hash = ? LIMIT 1', [hash('sha256', $token)]);
            if ($row === null || strtotime((string) $row['expires_at']) < time()) {
                Session::flash('error', 'That reset link is invalid or expired. Request a new one.');
                $this->redirect('forgot-password');
            }
            $db->update('users', [
                'password_hash' => password_hash($password, PASSWORD_ARGON2ID),
                'updated_at'    => date('Y-m-d H:i:s'),
            ], 'email = ?', [(string) $row['email']]);
            $db->delete('password_resets', 'email = ?', [(string) $row['email']]);
            Session::flash('success', 'Password updated — log in with your new password.');
        } catch (Throwable) {
            Session::flash('error', 'Password reset is temporarily unavailable.');
            $this->redirect('forgot-password');
        }
        $this->redirect('login');
    }
}
