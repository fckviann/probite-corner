<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

try {
    $router = new Router();
    $registerRoutes = require BASE_PATH . '/routes/web.php';
    $registerRoutes($router);
    $router->dispatch();
} catch (Throwable $e) {
    error_log('Unhandled Exception: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (Helpers::isAjaxRequest()) {
        Helpers::json([
            'ok' => false,
            'message' => 'Terjadi kesalahan internal pada server. Silakan coba lagi.',
        ], 500);
    }
    http_response_code(500);
    if ((bool) Helpers::appConfig('debug', false)) {
        echo '<pre>' . Helpers::e($e->getMessage() . "\n" . $e->getTraceAsString()) . '</pre>';
    } else {
        echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Gangguan Server — Probite Corner</title></head><body style="font-family:sans-serif;padding:48px;text-align:center;color:#1C1B1A;background:#F9F9F8;"><h2>Mohon maaf, terjadi gangguan sementara.</h2><p>Pastikan layanan MySQL aktif dan database <code>probite_corner</code> sudah diimpor sesuai README.</p></body></html>';
    }
}
