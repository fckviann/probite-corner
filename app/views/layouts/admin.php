<?php
$restaurant = Helpers::restaurantConfig();
$restaurantStatus = $restaurantStatus ?? Helpers::getRestaurantStatus();
$activeModule = $activeModule ?? 'dashboard';
$adminUser = $adminUser ?? ['display_name' => 'Admin', 'role' => 'Staff'];
$navItems = [
    ['key' => 'dashboard', 'label' => 'Overview',  'icon' => 'chart',  'url' => '/admin'],
    ['key' => 'orders',    'label' => 'Orders',    'icon' => 'orders', 'url' => '/admin/orders'],
    ['key' => 'queue',     'label' => 'Queue',     'icon' => 'queue',  'url' => '/admin/queue'],
    ['key' => 'menu',      'label' => 'Menu',      'icon' => 'menu',   'url' => '/admin/menu'],
    ['key' => 'inventory', 'label' => 'Inventory', 'icon' => 'box',    'url' => '/admin/inventory'],
];
$words = preg_split('/\s+/', trim((string) $adminUser['display_name'])) ?: [];
$initials = strtoupper(substr($words[0] ?? 'A', 0, 1) . substr($words[1] ?? '', 0, 1));
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Helpers::e($pageTitle ?? 'Admin — Probite Corner') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::asset('assets/css/tokens.css')) ?>" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::asset('assets/css/admin.css')) ?>" rel="stylesheet">
</head>
<body class="pb-admin-body">
    <?= Helpers::logoFilterSvg() ?>
    <div class="admin">
        <aside class="admin-sidebar">
            <a href="<?= Helpers::e(Helpers::url('/admin')) ?>" class="text-decoration-none">
                <?= Helpers::logoHtml(true) ?>
            </a>

            <nav>
                <?php foreach ($navItems as $item): ?>
                    <a href="<?= Helpers::e(Helpers::url($item['url'])) ?>"
                       class="<?= $activeModule === $item['key'] ? 'active' : '' ?>">
                        <?= Helpers::icon($item['icon'], 19) ?>
                        <span><?= Helpers::e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="admin-user-block">
                <div class="admin-user">
                    <span><?= Helpers::e($initials) ?></span>
                    <div>
                        <strong><?= Helpers::e($adminUser['display_name']) ?></strong>
                        <small><?= Helpers::e($adminUser['role']) ?></small>
                    </div>
                </div>
                <div class="admin-sidebar-actions">
                    <form method="post" action="<?= Helpers::e(Helpers::url('/admin/logout')) ?>" style="flex:1;margin:0;">
                        <?= Csrf::field() ?>
                        <button type="submit" class="admin-logout-btn w-100">
                            <?= Helpers::icon('logout', 14) ?> Logout
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="d-flex flex-column min-w-0">
            <header class="pb-admin-topbar">
                <button class="btn btn-sm text-white border-secondary" type="button" data-bs-toggle="offcanvas" data-bs-target="#pbAdminMobileSidebar" aria-label="Open menu">
                    <?= Helpers::icon('menu', 18) ?>
                </button>
                <?= Helpers::logoHtml(true) ?>
                <span class="pb-role-pill <?= $adminUser['role'] === 'Owner' ? 'is-owner' : 'is-staff' ?>">
                    <?= Helpers::e($adminUser['role']) ?>
                </span>
            </header>

            <main class="admin-content">
                <?= $content ?>
            </main>
        </div>
    </div>

    <div class="offcanvas offcanvas-start text-bg-dark" tabindex="-1" id="pbAdminMobileSidebar" style="--bs-offcanvas-width: 260px; --bs-offcanvas-bg: #1c1b1a;">
        <div class="offcanvas-header border-bottom border-secondary">
            <?= Helpers::logoHtml(true) ?>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-3">
            <nav class="d-grid gap-1 mb-auto">
                <?php foreach ($navItems as $item): ?>
                    <a href="<?= Helpers::e(Helpers::url($item['url'])) ?>"
                       class="d-flex align-items-center gap-2 px-3 py-2 rounded text-decoration-none <?= $activeModule === $item['key'] ? 'bg-secondary text-white fw-semibold' : 'text-white-50' ?>">
                        <?= Helpers::icon($item['icon'], 18) ?>
                        <span><?= Helpers::e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
            <div class="pt-3 border-top border-secondary mt-3">
                <div class="small fw-semibold text-white mb-2"><?= Helpers::e($adminUser['display_name']) ?> (<?= Helpers::e($adminUser['role']) ?>)</div>
                <form method="post" action="<?= Helpers::e(Helpers::url('/admin/logout')) ?>">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-danger btn-sm w-100">Logout</button>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="pbAdminOrderModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 pb-modal-card">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="aoModalTitle">Order Detail</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="aoModalBody">
                    <div class="text-center py-4 text-secondary small">Loading order details...</div>
                </div>
            </div>
        </div>
    </div>

    <div id="pbAdminToastContainer" class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1090;"></div>

    <script>
        window.PROBITE_ADMIN = <?= json_encode([
            'baseUrl' => Helpers::appConfig('base_url', ''),
            'csrfToken' => Csrf::token(),
            'role' => $adminUser['role'],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= Helpers::e(Helpers::asset('assets/js/admin.js')) ?>"></script>
</body>
</html>
