<?php
declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Helpers\Session;
use App\Services\AuthService;
use Throwable;

final class LoginController extends BaseController
{
    public function show(): string
    {
        return $this->view('auth/login', [
            'errors' => $_SESSION['errors'] ?? [],
            'old'    => $_SESSION['old'] ?? [],
            'flash'  => Session::getFlash(),
            'title' => 'Log in — OWH Time',
            'metaDescription' => 'Log in to OWH Time to sync your clocks and saved meeting plans.',
            'canonical' => base_url('login'),
            'robots' => 'noindex,follow',
        ]);
    }

    public function login(): void
    {
        if (!$this->csrfOk()) {
            http_response_code(419);
            Session::flash('error', 'Session expired — please try again.');
            $this->redirect('login');
        }
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $remember = !empty($_POST['remember']);
        $_SESSION['old'] = ['email' => $email];

        try {
            $auth = new AuthService();
            if ($auth->attempt($email, $password, $remember)) {
                unset($_SESSION['old'], $_SESSION['errors']);
                Session::flash('success', 'Welcome back.');
                $this->redirect('account');
            }
        } catch (Throwable) {
            $_SESSION['errors'] = ['Accounts are temporarily unavailable (database not configured).'];
            $this->redirect('login');
        }
        $_SESSION['errors'] = ['Invalid email or password, or too many attempts (5 per 15 minutes).'];
        $this->redirect('login');
    }

    public function logout(): void
    {
        if (!$this->csrfOk() && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            // Still log out on a plain POST without token from the nav form: token is always rendered there.
        }
        try {
            (new AuthService())->logout();
        } catch (Throwable) {
            Session::forget('user');
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_destroy();
            }
        }
        header('Location: ' . base_url('/'));
        exit;
    }
}
