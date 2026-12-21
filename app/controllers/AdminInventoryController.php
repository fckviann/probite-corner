<?php
declare(strict_types=1);

final class AdminInventoryController
{
    public function index(array $params = []): void
    {
        $user = AuthMiddleware::handle();

        $categoryModel = new CategoryModel();
        $productModel = new ProductModel();

        View::render('admin/inventory', [
            'pageTitle' => 'Inventori Ketersediaan — Admin Probite Corner',
            'activeModule' => 'inventory',
            'adminUser' => $user,
            'categories' => $categoryModel->all(),
            'products' => $productModel->getCatalog(),
            'availability' => $productModel->getAvailabilityCounts(),
        ], 'admin');
    }

    public function toggleAvailability(array $params = []): void
    {
        AuthMiddleware::handle();
        Csrf::requireValid(true);

        $productId = (int) ($params['id'] ?? 0);
        $body = Helpers::readJsonBody();
        $availability = trim((string) ($body['availability'] ?? ($_POST['availability'] ?? '')));

        if (!in_array($availability, ['Tersedia', 'Sold Out'], true)) {
            Helpers::json(['ok' => false, 'message' => 'Status ketersediaan hanya boleh Tersedia atau Sold Out.'], 422);
        }

        $productModel = new ProductModel();
        $existing = $productModel->findActive($productId);
        if (!$existing) {
            Helpers::json(['ok' => false, 'message' => 'Produk tidak ditemukan.'], 404);
        }

        $productModel->updateAvailability($productId, $availability);
        $counts = $productModel->getAvailabilityCounts();

        Helpers::json([
            'ok' => true,
            'product_id' => $productId,
            'availability' => $availability,
            'counts' => $counts,
        ]);
    }
}
