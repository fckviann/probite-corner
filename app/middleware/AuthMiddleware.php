<?php
declare(strict_types=1);

final class AuthMiddleware
{
    public static function handle(): array
    {
        $userId = $_SESSION['admin_user_id'] ?? null;
        $lastActivity = $_SESSION['admin_last_activity'] ?? null;
        $timeout = (int) Helpers::appConfig('session_timeout', 900);

        if (!$userId || !$lastActivity) {
            self::denyUnauthenticated(false);
        }

        if ((time() - (int) $lastActivity) > $timeout) {
            AuthService::logout();
            self::denyUnauthenticated(true);
        }

        $userModel = new UserModel();
        $user = $userModel->findActiveById((int) $userId);
        if (!$user) {
            AuthService::logout();
            self::denyUnauthenticated(false);
        }

        $_SESSION['admin_role'] = $user['role'];
        $_SESSION['admin_name'] = $user['display_name'];
        $_SESSION['admin_last_activity'] = time();

        return $user;
    }

    private static function denyUnauthenticated(bool $expired): never
    {
        if (Helpers::isAjaxRequest()) {
            Helpers::json([
                'ok' => false,
                'expired' => $expired,
                'message' => $expired
                    ? 'Sesi berakhir karena tidak ada aktivitas selama 15 menit. Silakan login kembali.'
                    : 'Autentikasi diperlukan.',
            ], 401);
        }
        $query = $expired ? '?expired=1' : '';
        Helpers::redirect('/admin/login' . $query);
    }
}
