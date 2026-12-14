<?php
declare(strict_types=1);

use App\Controllers\AccountController;
use App\Controllers\Admin\AdminController;
use App\Controllers\Api\ApiController;
use App\Controllers\Auth\ForgotPasswordController;
use App\Controllers\Auth\LoginController;
use App\Controllers\Auth\RegisterController;
use App\Controllers\CityController;
use App\Controllers\ConverterController;
use App\Controllers\HomeController;
use App\Controllers\LegalController;
use App\Controllers\PlannerController;
use App\Controllers\SearchController;
use App\Controllers\SitemapController;
use App\Controllers\TimezoneController;
use App\Controllers\WorldClockController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\GuestMiddleware;

// ── Frontend ────────────────────────────────────────────────────────
$router->get('/', [WorldClockController::class, 'index']);
$router->get('/convert', [ConverterController::class, 'show']);
// Wildcard captures the whole "2026-06-15T15:00@Asia/Kolkata/to/..." tail
// (IANA names contain slashes, so single-segment params cannot be used).
$router->get('/convert/{rest:.+}', [ConverterController::class, 'permalink']);
$router->get('/plan', [PlannerController::class, 'show']);
$router->post('/plan', [PlannerController::class, 'save']);
$router->get('/plan/{slug}', [PlannerController::class, 'showSaved']);
$router->get('/cities', [CityController::class, 'index']);
$router->get('/city/{slug}', [CityController::class, 'show']);
$router->get('/timezone/{iana:.+}', [TimezoneController::class, 'show']);
$router->get('/search', [SearchController::class, 'index']);
$router->get('/sitemap.xml', [SitemapController::class, 'index']);

// ── Existing company/legal pages ────────────────────────────────────
$router->get('/about', [HomeController::class, 'about']);
$router->get('/contact', [HomeController::class, 'contact']);
$router->post('/contact', [HomeController::class, 'submitContact']);
$router->get('/faq', [LegalController::class, 'faq']);
$router->get('/privacy', [LegalController::class, 'privacy']);
$router->get('/terms', [LegalController::class, 'terms']);
$router->get('/cookies', [LegalController::class, 'cookies']);

// ── Auth (guest-first: everything above works without an account) ───
$router->get('/login', [LoginController::class, 'show'], [GuestMiddleware::class]);
$router->post('/login', [LoginController::class, 'login']);
$router->get('/register', [RegisterController::class, 'show'], [GuestMiddleware::class]);
$router->post('/register', [RegisterController::class, 'register']);
$router->post('/logout', [LoginController::class, 'logout']);
$router->get('/forgot-password', [ForgotPasswordController::class, 'show']);
$router->post('/forgot-password', [ForgotPasswordController::class, 'send']);
$router->get('/reset/{token}', [ForgotPasswordController::class, 'showReset']);
$router->post('/reset/{token}', [ForgotPasswordController::class, 'reset']);
$router->get('/verify-email/{token}', [RegisterController::class, 'verify']);

// ── Account (auth required) ─────────────────────────────────────────
$router->get('/account', [AccountController::class, 'index'], [AuthMiddleware::class]);
$router->get('/account/clocks', [AccountController::class, 'clocks'], [AuthMiddleware::class]);
$router->post('/account/clocks', [AccountController::class, 'saveClocks'], [AuthMiddleware::class]);
$router->get('/account/plans', [AccountController::class, 'plans'], [AuthMiddleware::class]);
$router->post('/account/plans/delete', [AccountController::class, 'deletePlan'], [AuthMiddleware::class]);

// ── Admin (role: admin) ─────────────────────────────────────────────
$router->get('/admin', [AdminController::class, 'dashboard'], [AdminMiddleware::class]);
$router->get('/admin/cities', [AdminController::class, 'cities'], [AdminMiddleware::class]);
$router->post('/admin/cities', [AdminController::class, 'saveCity'], [AdminMiddleware::class]);
$router->post('/admin/cities/delete', [AdminController::class, 'deleteCity'], [AdminMiddleware::class]);
$router->get('/admin/timezones', [AdminController::class, 'timezones'], [AdminMiddleware::class]);
$router->get('/admin/analytics', [AdminController::class, 'analytics'], [AdminMiddleware::class]);
$router->post('/admin/cache/clear', [AdminController::class, 'clearCache'], [AdminMiddleware::class]);

// ── API v1 (query strings allowed; rate limited in controller) ──────
$router->get('/api/v1/now', [ApiController::class, 'now']);
$router->get('/api/v1/convert', [ApiController::class, 'convert']);
$router->get('/api/v1/cities', [ApiController::class, 'cities']);
$router->get('/api/v1/planner', [ApiController::class, 'planner']);
$router->get('/api/v1/timezones', [ApiController::class, 'timezones']);
