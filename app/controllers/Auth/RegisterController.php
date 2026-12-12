<?php
declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Helpers\Session;
use App\Libraries\Database;
use App\Services\AuthService;
use Throwable;

final class RegisterController extends BaseController
{
    public function show(): string
    {
        return $this->view('auth/register', [
            'errors' => $_SESSION['errors'] ?? [],
            'old'    => $_SESSION['old'] ?? [],
            'flash'  => Session::getFlash(),
            'title' => 'Create account — OWH Time',
            'metaDescription' => 'Free OWH Time account: saved clocks, saved meeting plans and synced devices. No card required.',
            'canonical' => base_url('register'),
            'robots' => 'noindex,follow',
        ]);
    }

    public function register(): void
    {
        if (!$this->csrfOk()) {
            http_response_code(419);
            Session::flash('error', 'Session expired — please try again.');
            $this->redirect('register');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');
        $_SESSION['old'] = ['name' => $name, 'email' => $email];

        $errors = [];
        if ($name === '' || mb_strlen($name) > 128) {
            $errors[] = 'Please enter your name.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (strlen($password) < 10) {
            $errors[] = 'Password must be at least 10 characters.';
        }
        if ($password !== $confirmation) {
            $errors[] = 'Passwords do not match.';
        }

        try {
            $db = Database::getInstance();
            if ($errors === [] && $db->fetch('SELECT id FROM users WHERE email = ? LIMIT 1', [$email]) !== null) {
                $errors[] = 'An account with that email already exists.';
            }
            if ($errors !== []) {
                $_SESSION['errors'] = $errors;
                $this->redirect('register');
            }

            $userId = (new AuthService())->register($name, $email, $password);
            $this->sendVerification($db, $userId, $email);
            unset($_SESSION['old'], $_SESSION['errors']);
            Session::flash('success', 'Account created. We sent a verification link to your email (check server logs in local dev).');
            $this->redirect('login');
        } catch (Throwable) {
            $_SESSION['errors'] = $errors !== [] ? $errors : ['Registration is temporarily unavailable (database not configured).'];
            $this->redirect('register');
        }
    }

    /** GET /verify-email/{token} */
    public function verify(string $token): void
    {
        try {
            $db = Database::getInstance();
            $row = $db->fetch('SELECT id,email_verify_expires_at FROM users WHERE email_verify_token_hash = ? LIMIT 1', [hash('sha256', $token)]);
            if ($row !== null && !empty($row['email_verify_expires_at']) && strtotime((string) $row['email_verify_expires_at']) >= time()) {
                $db->update('users', [
                    'email_verified_at' => date('Y-m-d H:i:s'),
                    'email_verify_token_hash' => null,
                    'email_verify_expires_at' => null,
                ], 'id = ?', [$row['id']]);
                Session::flash('success', 'Email verified — welcome to OWH Time.');
            } else {
                Session::flash('error', 'That verification link is invalid or expired.');
            }
        } catch (Throwable) {
            Session::flash('error', 'Email verification is temporarily unavailable.');
        }
        $this->redirect('login');
    }

    private function sendVerification($db, int $userId, string $email): void
    {
        $token = bin2hex(random_bytes(32));
        $db->update('users', [
            'email_verify_token_hash' => hash('sha256', $token),
            'email_verify_expires_at' => date('Y-m-d H:i:s', time() + 86400),
        ], 'id = ?', [$userId]);
        $link = base_url('verify-email/' . $token);
        $from = (string) config('app.url', '');
        @mail($email, 'Verify your OWH Time account', "Confirm your email: {$link}\n\nLink expires in 24 hours.\n");
        if ((bool) config('app.debug', false)) {
            @file_put_contents(BASE_PATH . '/storage/logs/mail.log', "[verify] to={$email} link={$link}\n", FILE_APPEND);
        }
        unset($from);
    }
}
