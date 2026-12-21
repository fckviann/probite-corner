<?php
declare(strict_types=1);

final class CustomerApiController
{
    public function catalog(array $params = []): void
    {
        $search = isset($_GET['q']) ? trim((string) $_GET['q']) : null;
        $categoryId = isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int) $_GET['category_id'] : null;

        $categoryModel = new CategoryModel();
        $productModel = new ProductModel();

        $products = $productModel->getCatalog($search, $categoryId);
        $formatted = array_map(static function (array $p): array {
            return [
                'id' => (int) $p['id'],
                'category_id' => (int) $p['category_id'],
                'category_name' => (string) $p['category_name'],
                'is_beverage' => (int) $p['is_beverage'],
                'code' => (string) $p['code'],
                'name' => (string) $p['name'],
                'description' => (string) ($p['description'] ?? ''),
                'price' => (int) $p['price'],
                'image_url' => Helpers::asset((string) $p['image_path']),
                'availability' => (string) $p['availability'],
                'protein_g' => $p['protein_g'] !== null ? (float) $p['protein_g'] : null,
                'calories_kcal' => $p['calories_kcal'] !== null ? (int) $p['calories_kcal'] : null,
                'added_sugar_g' => ((int) $p['is_beverage'] === 1 && $p['added_sugar_g'] !== null) ? (float) $p['added_sugar_g'] : null,
                'nutrition' => $p['nutrition'],
                'labels' => $p['labels'],
            ];
        }, $products);

        Helpers::json([
            'ok' => true,
            'restaurant_status' => Helpers::getRestaurantStatus(),
            'tax_rate' => (float) Helpers::appConfig('tax_rate', 0.10),
            'categories' => $categoryModel->all(),
            'products' => $formatted,
        ]);
    }

    public function queueSummary(array $params = []): void
    {
        $orderModel = new OrderModel();
        $productModel = new ProductModel();

        Helpers::json([
            'ok' => true,
            'restaurant_status' => Helpers::getRestaurantStatus(),
            'availability' => $productModel->getAvailabilityCounts(),
            'queue' => $orderModel->getTodayQueueSummary(),
        ]);
    }

    public function checkout(array $params = []): void
    {
        Csrf::requireValid(true);

        $payload = Helpers::readJsonBody();
        if (empty($payload)) {
            Helpers::json(['ok' => false, 'message' => 'Data pesanan tidak valid.'], 400);
        }

        $service = new CheckoutService();
        $result = $service->placeOrder($payload);

        $status = (int) ($result['status'] ?? ($result['ok'] ? 200 : 400));
        unset($result['status']);

        if (!empty($result['ok']) && !empty($result['order'])) {
            $result['receipt_url'] = Helpers::url('/receipt/' . $result['order']['order_code']);
        }

        Helpers::json($result, $status);
    }

    public function trackOrder(array $params = []): void
    {
        $raw = trim((string) ($_GET['queue'] ?? $_GET['code'] ?? ''));
        if ($raw === '') {
            Helpers::json([
                'ok' => false,
                'message' => 'Enter a valid queue number or today\'s order code.',
            ], 422);
        }

        $orderModel = new OrderModel();
        $order = null;
        $today = Helpers::todayJakarta();

        // Support full order code (e.g. 20261215-001 or PB-20261215-001) as well as queue number (001, #001, A-001)
        $cleanCode = preg_replace('/^(#|PB-)/i', '', $raw) ?? $raw;
        if (preg_match('/^\d{8}-\d{3,5}$/', $cleanCode)) {
            $candidate = $orderModel->findByCodeWithItems($cleanCode);
            if ($candidate && $candidate['order_date'] === $today && $candidate['order_status'] !== 'Dibatalkan') {
                $order = $candidate;
            }
        } elseif (preg_match('/^[#aA\-\s]*(\d{1,5})$/', $raw, $m)) {
            $order = $orderModel->findTodayForCustomerByQueue($m[1]);
        } else {
            Helpers::json([
                'ok' => false,
                'message' => 'Enter a valid queue number or today\'s order code.',
            ], 422);
        }

        if (!$order) {
            Helpers::json([
                'ok' => false,
                'message' => 'No active order found today for that queue number or order code.',
            ], 404);
        }

        Helpers::json([
            'ok' => true,
            'order' => [
                'order_code' => $order['order_code'],
                'order_date' => $order['order_date'],
                'queue_number' => $order['queue_number'],
                'customer_name' => $order['customer_name'],
                'subtotal' => (int) $order['subtotal'],
                'tax_rate' => (float) $order['tax_rate'],
                'tax_amount' => (int) $order['tax_amount'],
                'total' => (int) $order['total'],
                'payment_method' => $order['payment_method'],
                'payment_status' => $order['payment_status'],
                'order_status' => $order['order_status'],
                'created_at' => $order['created_at'],
                'updated_at' => $order['updated_at'],
                'receipt_url' => Helpers::url('/receipt/' . $order['order_code']),
                'items' => $order['items'],
            ],
        ]);
    }
}
