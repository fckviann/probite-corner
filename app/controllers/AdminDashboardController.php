<?php
declare(strict_types=1);

final class AdminDashboardController
{
    public function index(array $params = []): void
    {
        $user = AuthMiddleware::handle();

        $dashboardService = new DashboardService();
        $orderModel = new OrderModel();

        $metrics = $dashboardService->getTodayMetrics($user['role']);
        $recentOrders = $orderModel->getRecentToday(10);

        View::render('admin/dashboard', [
            'pageTitle' => 'Ringkasan — Admin Probite Corner',
            'activeModule' => 'dashboard',
            'adminUser' => $user,
            'metrics' => $metrics,
            'recentOrders' => $recentOrders,
            'restaurantStatus' => Helpers::getRestaurantStatus(),
        ], 'admin');
    }
}
