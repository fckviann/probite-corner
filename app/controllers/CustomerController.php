<?php
declare(strict_types=1);

final class CustomerController
{
    public function landing(array $params = []): void
    {
        $categoryModel = new CategoryModel();
        $productModel = new ProductModel();
        $orderModel = new OrderModel();

        View::render('customer/landing', [
            'pageTitle' => 'Probite Corner — Healthy Casual Dining',
            'activeNav' => 'home',
            'restaurant' => Helpers::restaurantConfig(),
            'restaurantStatus' => Helpers::getRestaurantStatus(),
            'categories' => $categoryModel->all(),
            'featuredProducts' => $productModel->getFeaturedForLanding(3),
            'availability' => $productModel->getAvailabilityCounts(),
            'queueSummary' => $orderModel->getTodayQueueSummary(),
        ], 'customer');
    }

    public function track(array $params = []): void
    {
        $initialQuery = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
        View::render('customer/track', [
            'pageTitle' => 'Track Order — Probite Corner',
            'activeNav' => 'track',
            'restaurant' => Helpers::restaurantConfig(),
            'restaurantStatus' => Helpers::getRestaurantStatus(),
            'initialQuery' => $initialQuery,
        ], 'customer');
    }

    public function order(array $params = []): void
    {
        $categoryModel = new CategoryModel();
        $productModel = new ProductModel();

        $categories = $categoryModel->all();
        $products = $productModel->getCatalog();

        $grouped = [];
        foreach ($categories as $cat) {
            $grouped[(int) $cat['id']] = [
                'category' => $cat,
                'products' => [],
            ];
        }
        foreach ($products as $prod) {
            $cid = (int) $prod['category_id'];
            if (isset($grouped[$cid])) {
                $grouped[$cid]['products'][] = $prod;
            }
        }

        View::render('customer/order', [
            'pageTitle' => 'Menu & Pemesanan — Probite Corner',
            'activeNav' => 'order',
            'restaurant' => Helpers::restaurantConfig(),
            'restaurantStatus' => Helpers::getRestaurantStatus(),
            'categories' => $categories,
            'groupedCatalog' => array_values($grouped),
            'productsFlat' => $products,
            'taxRate' => (float) Helpers::appConfig('tax_rate', 0.10),
        ], 'customer');
    }

    public function receipt(array $params = []): void
    {
        $code = trim((string) ($params['code'] ?? ''));
        $orderModel = new OrderModel();
        $order = $code !== '' ? $orderModel->findByCodeWithItems($code) : null;

        $today = Helpers::todayJakarta();
        if (!$order || $order['order_date'] !== $today || $order['order_status'] === 'Dibatalkan') {
            http_response_code(404);
            View::render('customer/receipt', [
                'pageTitle' => 'Struk Pesanan Tidak Ditemukan — Probite Corner',
                'activeNav' => 'order',
                'restaurant' => Helpers::restaurantConfig(),
                'restaurantStatus' => Helpers::getRestaurantStatus(),
                'order' => null,
            ], 'customer');
            return;
        }

        View::render('customer/receipt', [
            'pageTitle' => 'Struk Antrean #' . $order['queue_number'] . ' — Probite Corner',
            'activeNav' => 'order',
            'restaurant' => Helpers::restaurantConfig(),
            'restaurantStatus' => Helpers::getRestaurantStatus(),
            'order' => $order,
        ], 'customer');
    }
}
