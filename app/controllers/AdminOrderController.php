<?php
declare(strict_types=1);

final class AdminOrderController
{
    public function orders(array $params = []): void
    {
        $user = AuthMiddleware::handle();

        $today = Helpers::todayJakarta();
        $date = isset($_GET['date']) && Validator::isValidDate((string) $_GET['date'])
            ? (string) $_GET['date']
            : $today;
        $status = isset($_GET['status']) && $_GET['status'] !== '' ? trim((string) $_GET['status']) : null;
        $search = isset($_GET['q']) ? trim((string) $_GET['q']) : '';

        $orderModel = new OrderModel();
        $orders = $orderModel->listAdminOrders($date, $status, $search, 'DESC');

        View::render('admin/orders', [
            'pageTitle' => 'Pesanan — Admin Probite Corner',
            'activeModule' => 'orders',
            'adminUser' => $user,
            'orders' => $orders,
            'filterDate' => $date,
            'todayDate' => $today,
            'filterStatus' => $status ?? '',
            'filterSearch' => $search,
        ], 'admin');
    }

    public function queue(array $params = []): void
    {
        $user = AuthMiddleware::handle();

        $today = Helpers::todayJakarta();
        $status = isset($_GET['status']) && $_GET['status'] !== '' ? trim((string) $_GET['status']) : null;

        $orderModel = new OrderModel();
        $allToday = $orderModel->listAdminOrders($today, null, null, 'ASC');
        $orders = $status ? array_values(array_filter($allToday, static fn (array $o) => $o['order_status'] === $status)) : $allToday;

        $counts = ['Semua' => count($allToday), 'Baru' => 0, 'Diproses' => 0, 'Siap' => 0, 'Disajikan' => 0, 'Dibatalkan' => 0];
        foreach ($allToday as $o) {
            if (isset($counts[$o['order_status']])) {
                $counts[$o['order_status']]++;
            }
        }

        View::render('admin/queue', [
            'pageTitle' => 'Antrean Hari Ini — Admin Probite Corner',
            'activeModule' => 'queue',
            'adminUser' => $user,
            'orders' => $orders,
            'statusCounts' => $counts,
            'filterStatus' => $status ?? '',
            'todayDate' => $today,
        ], 'admin');
    }

    public function detail(array $params = []): void
    {
        AuthMiddleware::handle();

        $orderId = (int) ($params['id'] ?? 0);
        $orderModel = new OrderModel();
        $order = $orderId > 0 ? $orderModel->findWithItems($orderId) : null;

        if (!$order) {
            Helpers::json(['ok' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        Helpers::json([
            'ok' => true,
            'order' => $order,
            'allowed_next_statuses' => OrderStateService::getAllowedNextStatuses($order['order_status'], $order['payment_status']),
        ]);
    }

    public function updateStatus(array $params = []): void
    {
        AuthMiddleware::handle();
        Csrf::requireValid(true);

        $orderId = (int) ($params['id'] ?? 0);
        $body = Helpers::readJsonBody();
        $targetStatus = trim((string) ($body['order_status'] ?? ($_POST['order_status'] ?? '')));

        $service = new OrderStateService();
        $result = $service->updateOrderStatus($orderId, $targetStatus);

        $status = (int) ($result['status'] ?? 200);
        unset($result['status']);
        Helpers::json($result, $status);
    }

    public function markPaid(array $params = []): void
    {
        AuthMiddleware::handle();
        Csrf::requireValid(true);

        $orderId = (int) ($params['id'] ?? 0);
        $service = new OrderStateService();
        $result = $service->markPaid($orderId);

        $status = (int) ($result['status'] ?? 200);
        unset($result['status']);
        Helpers::json($result, $status);
    }
}
