<?php
declare(strict_types=1);

final class Csrf
{
    private const SESSION_KEY = '_probite_csrf_token';

    public static function token(): string
    {
        if (empty($_SESSION[self::SESSION_KEY]) || !is_string($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::SESSION_KEY];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . Helpers::e(self::token()) . '">';
    }

    public static function verify(?string $provided = null): bool
    {
        $expected = $_SESSION[self::SESSION_KEY] ?? '';
        if (!is_string($expected) || $expected === '') {
            return false;
        }
        $candidate = $provided
            ?? ($_POST['_csrf'] ?? null)
            ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);

        if (!is_string($candidate) || $candidate === '') {
            return false;
        }
        return hash_equals($expected, $candidate);
    }

    public static function requireValid(bool $asJson = false): void
    {
        if (!self::verify()) {
            if ($asJson || Helpers::isAjaxRequest()) {
                Helpers::json(['ok' => false, 'message' => 'Sesi keamanan (CSRF) tidak valid. Muat ulang halaman lalu coba kembali.'], 419);
            }
            http_response_code(419);
            exit('Sesi keamanan tidak valid. Silakan muat ulang halaman.');
        }
    }
}
