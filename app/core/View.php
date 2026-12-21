<?php
declare(strict_types=1);

final class View
{
    public static function render(string $template, array $data = [], ?string $layout = null): void
    {
        $viewFile = APP_PATH . '/views/' . ltrim($template, '/') . '.php';
        if (!is_file($viewFile)) {
            http_response_code(500);
            exit('View tidak ditemukan.');
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        if ($layout === null) {
            echo $content;
            return;
        }

        $layoutFile = APP_PATH . '/views/layouts/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            http_response_code(500);
            exit('Layout tidak ditemukan.');
        }
        require $layoutFile;
    }
}
