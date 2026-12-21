<?php
declare(strict_types=1);

final class AdminAuthController
{
    public function loginForm(array $params = []): void
    {
        if (!empty($_SESSION['admin_user_id']) && !empty($_SESSION['admin_last_activity'])) {
            $timeout = (int) Helpers::appConfig('session_timeout', 900);
            if ((time() - (int) $_SESSION['admin_last_activity']) <= $timeout) {
                Helpers::redirect('/admin');
            }
            AuthService::logout();
        }

        $userModel = new UserModel();
        View::render('admin/login', [
            'pageTitle' => 'Login Admin — Probite Corner',
            'profiles' => $userModel->getActiveProfiles(),
            'expired' => isset($_GET['expired']) && $_GET['expired'] === '1',
            'error' => Helpers::flash('error'),
            'success' => Helpers::flash('success'),
        ]);
    }

    public function loginSubmit(array $params = []): void
    {
        Csrf::requireValid(false);

        $userId = (int) ($_POST['user_id'] ?? 0);
        $pin = (string) ($_POST['pin'] ?? '');

        $res = AuthService::attempt($userId, $pin);
        if (!$res['ok']) {
            Helpers::flash('error', $res['message']);
            Helpers::redirect('/admin/login');
        }

        Helpers::redirect('/admin');
    }

    public function logout(array $params = []): void
    {
        Csrf::requireValid(false);
        AuthService::logout();
        Helpers::flash('success', 'Anda telah keluar dari panel Admin.');
        Helpers::redirect('/admin/login');
    }
}
