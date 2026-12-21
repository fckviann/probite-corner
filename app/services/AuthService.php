<?php
declare(strict_types=1);

final class AuthService
{
    public static function attempt(int $userId, string $pin): array
    {
        if ($userId <= 0 || trim($pin) === '') {
            return ['ok' => false, 'message' => 'Pilih profil akun dan masukkan PIN.'];
        }

        $userModel = new UserModel();
        $user = $userModel->findActiveWithPinById($userId);

        if (!$user || !password_verify($pin, (string) $user['pin_hash'])) {
            return ['ok' => false, 'message' => 'PIN tidak sesuai. Periksa kembali profil dan PIN Anda.'];
        }

        session_regenerate_id(true);
        $_SESSION['admin_user_id'] = (int) $user['id'];
        $_SESSION['admin_name'] = (string) $user['display_name'];
        $_SESSION['admin_role'] = (string) $user['role'];
        $_SESSION['admin_last_activity'] = time();

        return ['ok' => true, 'user' => $user];
    }

    public static function logout(): void
    {
        unset(
            $_SESSION['admin_user_id'],
            $_SESSION['admin_name'],
            $_SESSION['admin_role'],
            $_SESSION['admin_last_activity']
        );
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
