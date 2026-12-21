<?php
declare(strict_types=1);

return (static function (): array {
    $envBase = trim((string) env('APP_BASE_URL', ''));
    if ($envBase !== '') {
        $baseUrl = rtrim($envBase, '/');
        $assetUrl = $baseUrl;
    } else {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $dir = rtrim(dirname($scriptName), '/');
        if ($dir === '.' || $dir === '\\') {
            $dir = '';
        }
        $requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if (str_ends_with($dir, '/public') && !str_starts_with($requestUri, $dir)) {
            $baseUrl = substr($dir, 0, -strlen('/public'));
            $assetUrl = $dir;
        } else {
            $baseUrl = $dir;
            if (defined('PROBITE_ENTRY_ROOT') && !str_ends_with($dir, '/public')) {
                $assetUrl = $dir . '/public';
            } else {
                $assetUrl = $dir;
            }
        }
    }

    return [
        'name' => (string) env('APP_NAME', 'Probite Corner'),
        'env' => (string) env('APP_ENV', 'local'),
        'debug' => filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
        'timezone' => (string) env('APP_TIMEZONE', 'Asia/Jakarta'),
        'base_url' => $baseUrl,
        'asset_url' => $assetUrl,
        'session_timeout' => max(60, (int) env('SESSION_TIMEOUT_SECONDS', 900)),
        'tax_rate' => (float) env('TAX_RATE', 0.10),
        'upload_max_bytes' => (int) env('UPLOAD_MAX_BYTES', 2097152),
        'upload_dir' => trim((string) env('UPLOAD_DIR', 'uploads/products'), '/'),
    ];
})();
