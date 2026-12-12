<?php
declare(strict_types=1);

namespace App\Libraries;

final class View
{
    /**
     * Render a view inside a layout.
     *
     * @param string $view   e.g. "frontend/home"  -> app/views/frontend/home.php
     * @param array  $data   variables extracted into the view
     * @param string $layout e.g. "main"           -> templates/main.php
     */
    public static function render(string $view, array $data = [], string $layout = 'main'): void
    {
        $viewFile   = BASE_PATH . '/app/views/' . str_replace('.', '/', $view) . '.php';
        $layoutFile = BASE_PATH . '/templates/' . $layout . '.php';

        if (!is_file($viewFile)) {
            throw new \RuntimeException("View not found: {$viewFile}");
        }
        if (!is_file($layoutFile)) {
            throw new \RuntimeException("Layout not found: {$layoutFile}");
        }

        // Make $data available as individual variables inside the view
        extract($data, EXTR_SKIP);

        // Capture the view's output
        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        // Render the layout with $content available
        require $layoutFile;
    }

    /** Convenience for JSON responses */
    public static function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** Redirect helper (always exit after) */
    public static function redirect(string $path): void
    {
        header('Location: ' . base_url($path));
        exit;
    }
}