<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Session;

final class AdminMiddleware
{
    public function handle(): bool
    {
        $user = Session::get('user');
        if (!is_array($user)) {
            Session::flash('error', 'Please login to continue.');
            header('Location: ' . base_url('login'));
            return false;
        }
        if (($user['role'] ?? 'user') !== 'admin') {
            http_response_code(403);
            echo '403 — Admin access required.';
            return false;
        }
        Session::set('last_activity', time());
        return true;
    }
}
