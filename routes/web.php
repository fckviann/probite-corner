<?php
declare(strict_types=1);

return static function (Router $router): void {
    $router->get('/', [CustomerController::class, 'landing']);
    $router->get('/order', [CustomerController::class, 'order']);
    $router->get('/track', [CustomerController::class, 'track']);
    $router->get('/receipt/{code}', [CustomerController::class, 'receipt']);

    $router->get('/api/catalog', [CustomerApiController::class, 'catalog']);
    $router->get('/api/queue-summary', [CustomerApiController::class, 'queueSummary']);
    $router->post('/api/checkout', [CustomerApiController::class, 'checkout']);
    $router->get('/api/orders/track', [CustomerApiController::class, 'trackOrder']);

    $router->get('/admin/login', [AdminAuthController::class, 'loginForm']);
    $router->post('/admin/login', [AdminAuthController::class, 'loginSubmit']);
    $router->post('/admin/logout', [AdminAuthController::class, 'logout']);

    $router->get('/admin', [AdminDashboardController::class, 'index']);

    $router->get('/admin/orders', [AdminOrderController::class, 'orders']);
    $router->get('/admin/queue', [AdminOrderController::class, 'queue']);
    $router->get('/admin/api/orders/{id}', [AdminOrderController::class, 'detail']);
    $router->post('/admin/api/orders/{id}/status', [AdminOrderController::class, 'updateStatus']);
    $router->post('/admin/api/orders/{id}/pay', [AdminOrderController::class, 'markPaid']);

    $router->get('/admin/menu', [AdminMenuController::class, 'index']);
    $router->post('/admin/menu/products/create', [AdminMenuController::class, 'createProduct']);
    $router->post('/admin/menu/products/{id}/update', [AdminMenuController::class, 'updateProduct']);
    $router->post('/admin/menu/products/{id}/delete', [AdminMenuController::class, 'deleteProduct']);
    $router->post('/admin/menu/categories/create', [AdminMenuController::class, 'createCategory']);
    $router->post('/admin/menu/categories/{id}/update', [AdminMenuController::class, 'updateCategory']);
    $router->post('/admin/menu/categories/{id}/delete', [AdminMenuController::class, 'deleteCategory']);
    $router->post('/admin/menu/labels/create', [AdminMenuController::class, 'createLabel']);
    $router->post('/admin/menu/labels/{id}/update', [AdminMenuController::class, 'updateLabel']);
    $router->post('/admin/menu/labels/{id}/delete', [AdminMenuController::class, 'deleteLabel']);

    $router->get('/admin/inventory', [AdminInventoryController::class, 'index']);
    $router->post('/admin/api/inventory/{id}/availability', [AdminInventoryController::class, 'toggleAvailability']);
};
