<?php
$restaurant = $restaurant ?? Helpers::restaurantConfig();
$restaurantStatus = $restaurantStatus ?? Helpers::getRestaurantStatus();
$activeNav = $activeNav ?? 'home';
$pageTitle = $pageTitle ?? 'Probite Corner';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Helpers::e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::asset('assets/css/tokens.css')) ?>" rel="stylesheet">
    <link href="<?= Helpers::e(Helpers::asset('assets/css/customer.css')) ?>" rel="stylesheet">
</head>
<body>
    <?= Helpers::logoFilterSvg() ?>
    <header class="site-header">
        <div class="shell header-inner">
            <a class="brand-button" href="<?= Helpers::e(Helpers::url('/')) ?>">
                <?= Helpers::logoHtml() ?>
            </a>
            <nav class="main-nav" id="pbMainNav">
                <a class="<?= $activeNav === 'home' ? 'active' : '' ?>" href="<?= Helpers::e(Helpers::url('/')) ?>">Home</a>
                <span class="nav-divider" aria-hidden="true"></span>
                <a class="<?= $activeNav === 'order' ? 'active' : '' ?>" href="<?= Helpers::e(Helpers::url('/order')) ?>">Menu</a>
                <a class="mobile-only-nav <?= $activeNav === 'track' ? 'active' : '' ?>" href="<?= Helpers::e(Helpers::url('/track')) ?>">My order</a>
            </nav>
            <div class="header-actions">
                <a class="cart-link" href="<?= Helpers::e(Helpers::url('/order')) ?>" id="pbHeaderCartLink" aria-label="Open shopping cart">
                    <span class="cart-icon-wrap"><?= Helpers::icon('cart', 20, 2.2) ?></span>
                    <span class="cart-count tabular-nums" id="pbHeaderCartCount">0</span>
                </a>
                <a class="button primary desktop-order" href="<?= Helpers::e(Helpers::url('/track')) ?>">
                    My order
                </a>
                <button type="button" class="menu-toggle" id="pbMenuToggle" aria-label="Toggle navigation" aria-expanded="false">
                    <span id="pbMenuIconOpen"><?= Helpers::icon('menu') ?></span>
                    <span id="pbMenuIconClose" class="d-none"><?= Helpers::icon('close') ?></span>
                </button>
            </div>
        </div>
    </header>

    <?= $content ?>

    <footer class="site-footer" id="visit">
        <div class="shell footer-columns">
            <div class="footer-col footer-col-brand">
                <a href="<?= Helpers::e(Helpers::url('/')) ?>" class="footer-brand-link" aria-label="Probite Corner Home">
                    <?= Helpers::logoHtml(true) ?>
                </a>
            </div>

            <div class="footer-col">
                <div class="footer-col-title">
                    <?= Helpers::icon('clock', 18) ?>
                    <span>Opening Hours</span>
                </div>
                <strong class="footer-line-primary">Mon &ndash; Sun</strong>
                <span class="footer-line-secondary tabular-nums">10.00 - 00.00</span>
            </div>

            <div class="footer-col">
                <div class="footer-col-title">
                    <?= Helpers::icon('pin', 18) ?>
                    <span>Location</span>
                </div>
                <strong class="footer-line-primary"><?= Helpers::e($restaurant['location_name'] ?? 'Probite Corner Surabaya') ?></strong>
                <span class="footer-line-secondary"><?= Helpers::e($restaurant['address']) ?></span>
            </div>

            <div class="footer-col">
                <div class="footer-col-title">
                    <?= Helpers::icon('phone', 18) ?>
                    <span>Contact</span>
                </div>
                <strong class="footer-line-primary tabular-nums"><?= Helpers::e($restaurant['phone']) ?></strong>
                <a href="mailto:<?= Helpers::e($restaurant['email'] ?? 'probitemeal@gmail.com') ?>" class="footer-line-secondary footer-email-link">
                    <?= Helpers::e($restaurant['email'] ?? 'probitemeal@gmail.com') ?>
                </a>
            </div>

            <div class="footer-col footer-col-social">
                <div class="footer-col-title">
                    <span>Follow Us</span>
                </div>
                <div class="footer-social-list">
                    <a href="#visit" class="footer-social-btn" aria-label="Instagram Probite Corner" title="<?= Helpers::e($restaurant['instagram'] ?? '@probitecorner') ?>">
                        <?= Helpers::icon('instagram', 18) ?>
                    </a>
                    <a href="#visit" class="footer-social-btn" aria-label="TikTok Probite Corner" title="TikTok @probitecorner">
                        <?= Helpers::icon('tiktok', 18) ?>
                    </a>
                    <a href="#visit" class="footer-social-btn" aria-label="Probite Corner Location" title="<?= Helpers::e($restaurant['address']) ?>">
                        <?= Helpers::icon('pin', 18) ?>
                    </a>
                </div>
            </div>
        </div>

        <div class="footer-bottom-wrap">
            <div class="shell footer-bottom">
                <span>&copy; <?= date('Y') ?> Probite Corner. All rights reserved.</span>
                <a href="<?= Helpers::e(Helpers::url('/admin/login')) ?>" class="footer-staff-link">I&rsquo;m a Staff</a>
            </div>
        </div>
    </footer>

    <div id="pbToastContainer" class="pb-toast-stack" aria-live="polite"></div>

    <script>
        window.PROBITE_CONFIG = <?= json_encode([
            'baseUrl' => Helpers::appConfig('base_url', ''),
            'assetUrl' => Helpers::appConfig('asset_url', ''),
            'csrfToken' => Csrf::token(),
            'taxRate' => (float) Helpers::appConfig('tax_rate', 0.10),
            'isOpen' => (bool) $restaurantStatus['is_open'],
            'statusLabel' => $restaurantStatus['label'],
            'todayHours' => $restaurantStatus['today_hours'],
            'todayDate' => Helpers::todayJakarta(),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script src="<?= Helpers::e(Helpers::asset('assets/js/app.js')) ?>"></script>
    <?php if (!empty($extraScripts) && is_array($extraScripts)): ?>
        <?php foreach ($extraScripts as $script): ?>
            <script src="<?= Helpers::e(Helpers::asset($script)) ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
