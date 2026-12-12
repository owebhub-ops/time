<?php
declare(strict_types=1);
namespace App\Libraries;

final class Router
{
    private array $routes = [];
    private array $middleware = [];

    public function get(string $p, array|callable $h, array $mw = []): void
    {
        $this->add('GET', $p, $h, $mw);
    }
    public function post(string $p, array|callable $h, array $mw = []): void
    {
        $this->add('POST', $p, $h, $mw);
    }
    public function put(string $p, array|callable $h, array $mw = []): void
    {
        $this->add('PUT', $p, $h, $mw);
    }
    public function delete(string $p, array|callable $h, array $mw = []): void
    {
        $this->add('DELETE', $p, $h, $mw);
    }

    private function add(string $method, string $path, array|callable $h, array $mw): void
    {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'handler' => $h,
            'middleware' => $mw,
            'regex' => $this->toRegex($path),
        ];
    }

    /**
     * Convert /users/{id} -> #^/users/(?P<id>[^/]+)$#
     * Wildcard params carry their own regex: /timezone/{iana:.+}
     * (needed for IANA names such as Asia/Tokyo, which contain a slash).
     */
    private function toRegex(string $path): string
    {
        $pattern = preg_replace_callback(
            '#\{([a-zA-Z_][a-zA-Z0-9_]*)(?::([^{}]+))?\}#',
            static fn (array $m): string => '(?P<' . $m[1] . '>' . (($m[2] ?? '') !== '' ? $m[2] : '[^/]+') . ')',
            $path
        );
        return '#^' . rtrim($pattern, '/') . '/?$#';
    }

    public function dispatch(string $method, string $uri): void
    {
        // 1) Path only, no query string
        $path = parse_url($uri, PHP_URL_PATH) ?? '/';

        // 2) Strip base path (handles subfolder installs on Windows & Unix)
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        $base = str_replace('\\', '/', dirname($script));
        if ($base === '.' || $base === '/') {
            $base = '';
        }
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }

        // 3) Normalize: leading slash, no trailing slash (root stays "/")
        $uri = '/' . trim($path, '/');

        // 4) Match
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method)
                continue;
            if (preg_match($route['regex'], $uri, $matches)) {

                // Middleware chain
                foreach ($route['middleware'] as $mw) {
                    $result = (new $mw())->handle();
                    if ($result === false)
                        return; // short-circuited (redirect)
                }

                // rawurldecode so %2F-encoded IANA names (Asia%2FTokyo) and
                // plain slash forms (Asia/Tokyo, via {name:.+}) both arrive intact.
                $params = array_map(
                    static fn (string $v): string => rawurldecode($v),
                    array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY)
                );
                $handler = $route['handler'];

                if (is_callable($handler)) {
                    echo $handler(...array_values($params));
                    return;
                }

                [$class, $action] = $handler;
                $controller = new $class();
                echo $controller->$action(...array_values($params));
                return;
            }
        }

        http_response_code(404);
        $view = dirname(__DIR__) . '/views/errors/404.php';
        if (file_exists($view)) {
            require $view;
        } else {
            echo '404 Not Found';
        }
    }
}