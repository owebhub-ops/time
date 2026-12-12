<?php
namespace App\Middleware;

use App\Helpers\Session;

class AuthMiddleware
{
    public function handle(): bool
    {
        if (!Session::has('user')) {
            Session::flash('error', 'Please login to continue');
            header('Location: ' . base_url('login'));
            return false;
        }
        // Idle timeout
        $lifetime = (int) config('app.session.lifetime', 120) * 60;
        if (time() - (int) Session::get('last_activity', time()) > $lifetime) {
            Session::forget('user');
            Session::flash('error', 'Session expired, please login again');
            header('Location: ' . base_url('login'));
            return false;
        }
        Session::set('last_activity', time());
        return true;
    }
}