<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Session;

final class GuestMiddleware
{
    public function handle(): bool
    {
        if (Session::has('user')) {
            header('Location: ' . base_url('account'));
            return false;
        }
        return true;
    }
}
