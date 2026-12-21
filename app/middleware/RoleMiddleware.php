<?php
declare(strict_types=1);

final class RoleMiddleware
{
    public static function requireOwner(array $user): void
    {
        if (($user['role'] ?? '') !== 'Owner') {
            if (Helpers::isAjaxRequest()) {
                Helpers::json([
                    'ok' => false,
                    'message' => 'Akses ditolak. Aksi ini hanya diizinkan untuk Owner.',
                ], 403);
            }
            http_response_code(403);
            Helpers::flash('error', 'Akses ditolak. Fitur ini khusus Owner.');
            Helpers::redirect('/admin');
        }
    }
}
