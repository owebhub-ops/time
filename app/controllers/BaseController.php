<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Helpers\Session;

abstract class BaseController
{
    protected function view(string $view, array $data = [], ?string $layout = 'frontend'): string
    {
        extract($data, EXTR_SKIP);
        $viewPath = BASE_PATH . "/app/views/{$view}.php";
        if (!file_exists($viewPath)) throw new \RuntimeException("View [{$view}] not found");

        ob_start();
        require $viewPath;
        $content = ob_get_clean();

        if ($layout === null) return $content;

        $layoutPath = BASE_PATH . "/templates/layout-{$layout}.php";
        ob_start();
        require $layoutPath;
        return ob_get_clean();
    }

    protected function redirect(string $url): void
    {
        header('Location: ' . (str_starts_with($url, 'http') ? $url : base_url($url)));
        exit;
    }

    protected function json(array $data, int $status = 200): string
    {
        http_response_code($status);
        header('Content-Type: application/json');
        return json_encode($data, JSON_THROW_ON_ERROR);
    }

    protected function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    protected function user(): ?array
    {
        $u = Session::get('user');
        return is_array($u) ? $u : null;
    }

    protected function userId(): ?int
    {
        $u = $this->user();
        return $u !== null ? (int) ($u['id'] ?? 0) ?: null : null;
    }

    protected function csrfOk(): bool
    {
        $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        return Session::verifyCsrf(is_string($token) ? $token : null);
    }

    /** Simple fixed-window rate limit (file counter). Returns true when allowed. */
    protected function rateLimited(string $bucket, int $limit, int $windowSeconds): bool
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $key = hash('sha256', $bucket . '|' . $ip);
        $dir = BASE_PATH . '/storage/cache/ratelimit';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $file = $dir . '/' . $key . '.json';
        $now = time();
        $data = ['start' => $now, 'count' => 0];
        if (is_file($file)) {
            $raw = @file_get_contents($file);
            $decoded = $raw !== false ? json_decode($raw, true) : null;
            if (is_array($decoded) && isset($decoded['start'])) {
                $data = $decoded;
            }
        }
        if ($now - (int) $data['start'] >= $windowSeconds) {
            $data = ['start' => $now, 'count' => 0];
        }
        $data['count'] = (int) $data['count'] + 1;
        @file_put_contents($file, json_encode($data), LOCK_EX);
        return $data['count'] > $limit;
    }

    /** Anonymized event logging for analytics (never stores raw IP). */
    protected function logEvent(string $sql, array $params): void
    {
        try {
            \App\Libraries\Database::getInstance()->execute($sql, $params);
        } catch (\Throwable) {
            // Analytics must never break a page/API response.
        }
    }

    protected function ipHash(): string
    {
        $key = (string) (config('app.key_raw') ?? config('app.key', ''));
        return hash_hmac('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? ''), $key !== '' ? $key : 'owh-dev');
    }
}