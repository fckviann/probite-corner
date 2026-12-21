<?php $extraScripts = ['assets/js/catalog.js']; ?>
<main class="order-page">
    <div id="pbOrderWorkspace">
        <div class="shell order-title">
            <div>
                <p class="kicker">Fresh from the kitchen</p>
                <h1>Order your meal</h1>
            </div>
            <div class="prep-time">
                <?= Helpers::icon('clock') ?>
                <span>
                    <strong><?= $restaurantStatus['is_open'] ? '15–20 min' : 'Closed now' ?></strong>
                    <?= $restaurantStatus['is_open'] ? 'Pickup & dine-in' : Helpers::e($restaurantStatus['today_hours']) ?>
                </span>
            </div>
        </div>

        <div class="filter-wrap">
            <div class="shell filter-row">
                <label class="search">
                    <?= Helpers::icon('search', 18) ?>
                    <input type="search" id="pbCatalogSearch" placeholder="Search menu" aria-label="Search menu">
                </label>
                <div class="categories" id="pbCategoryFilterBar" role="tablist" aria-label="Filter categories">
                    <button type="button" class="pb-filter-pill active" data-category-id="all" data-category-label="All dishes">All</button>
                    <?php foreach ($categories as $cat): ?>
                        <button type="button"
                                class="pb-filter-pill"
                                data-category-id="<?= (int) $cat['id'] ?>"
                                data-category-slug="<?= Helpers::e($cat['slug']) ?>"
                                data-category-label="<?= Helpers::e($cat['name']) ?>">
                            <?= Helpers::e($cat['name']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="shell order-layout">
            <section>
                <div class="result-line">
                    <strong id="pbResultTitle">All dishes</strong>
                    <span id="pbResultCount" class="tabular-nums"><?= count($productsFlat) ?> items</span>
                </div>

                <div class="menu-grid order-grid" id="pbOrderGrid">
                    <?php foreach ($productsFlat as $prod): ?>
                        <?php
                            $isSoldOut = $prod['availability'] === 'Sold Out';
                            $disabledAction = $isSoldOut || !$restaurantStatus['is_open'];
                            $nutLine = Helpers::formatCardNutrition($prod);
                        ?>
                        <article class="food-card pb-product-col <?= $isSoldOut ? 'sold-out' : '' ?>"
                                 data-product-id="<?= (int) $prod['id'] ?>"
                                 data-category-id="<?= (int) $prod['category_id'] ?>"
                                 data-product-name="<?= Helpers::e(strtolower($prod['name'])) ?>">
                            <div class="food-image pb-open-detail" role="button" tabindex="0" data-product-id="<?= (int) $prod['id'] ?>">
                                <img src="<?= Helpers::e(Helpers::asset($prod['image_path'])) ?>" alt="<?= Helpers::e($prod['name']) ?>" loading="lazy">
                                <?php if (!empty($prod['labels'])): ?>
                                    <div class="food-card-badges">
                                        <?php foreach ($prod['labels'] as $lbl): ?>
                                            <span class="pb-global-label"><?= Helpers::e($lbl['name']) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($isSoldOut): ?>
                                    <span class="sold-label">Sold out</span>
                                <?php endif; ?>
                                <span class="food-qty-badge tabular-nums d-none" data-card-qty="<?= (int) $prod['id'] ?>"></span>
                            </div>
                            <div class="food-info">
                                <span class="category"><?= Helpers::e($prod['category_name']) ?></span>
                                <h3 class="pb-open-detail" role="button" tabindex="0" data-product-id="<?= (int) $prod['id'] ?>">
                                    <?= Helpers::e($prod['name']) ?>
                                </h3>
                                <div class="food-bottom">
                                    <div>
                                        <strong class="tabular-nums"><?= Helpers::e(Helpers::formatRupiah((int) $prod['price'])) ?></strong>
                                        <?php if ($nutLine !== ''): ?>
                                            <small><?= Helpers::e($nutLine) ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <button type="button"
                                            class="food-add-btn pb-add-btn"
                                            data-product-id="<?= (int) $prod['id'] ?>"
                                            <?= $disabledAction ? 'disabled' : '' ?>
                                            aria-label="Add <?= Helpers::e($prod['name']) ?>">
                                        <?= Helpers::icon('plus', 19) ?>
                                    </button>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <div id="pbCatalogEmpty" class="empty d-none">
                    No dishes match your search.
                </div>
            </section>

            <aside class="cart-panel">
                <div class="cart-heading">
                    <h2>Your order</h2>
                    <span class="tabular-nums" id="pbDesktopCartCount">0 items</span>
                </div>
                <div class="cart-items" id="pbDesktopCartBody"></div>
                <div id="pbDesktopCartTotals"></div>
                <div id="pbDesktopCartAlert" class="cart-warning-box d-none"></div>
                <?php if (!$restaurantStatus['is_open']): ?>
                    <div class="cart-warning-box" role="alert">
                        Kitchen is currently closed (<?= Helpers::e($restaurantStatus['today_hours']) ?>).
                    </div>
                <?php endif; ?>
                <button type="button"
                        class="button primary full pb-open-checkout-btn"
                        id="pbDesktopCheckoutBtn"
                        disabled>
                    Checkout &middot; Rp 0
                </button>
            </aside>
        </div>

        <button type="button" class="mobile-cart-bar d-none" id="pbMobileCartBar">
            <span>
                <?= Helpers::icon('bag') ?>
                <em style="font-style:normal;" class="tabular-nums" id="pbMobileCartCount">0 items</em>
            </span>
            <strong class="tabular-nums" id="pbMobileCartTotal">View cart &middot; Rp 0</strong>
        </button>
    </div>

    <!-- Order Success Screen (shown immediately after checkout, matching Figma OrderSuccess) -->
    <section class="success-page d-none" id="pbOrderSuccessSection">
        <div class="success-icon">
            <?= Helpers::icon('check', 32) ?>
        </div>
        <p class="kicker">Order received</p>
        <h1>We&rsquo;re preparing your meal.</h1>
        <p>
            Show this queue number at the counter.<br>
            Estimated ready time is 15–20 minutes.
        </p>
        <div class="queue-number">
            <span>Queue number</span>
            <strong class="tabular-nums" id="pbSuccessQueueNum">#001</strong>
            <small class="tabular-nums" id="pbSuccessOrderCode"></small>
        </div>
        <div class="success-actions">
            <a class="button primary" id="pbSuccessReceiptLink" href="#">View digital receipt</a>
            <a class="button outline" id="pbSuccessTrackLink" href="<?= Helpers::e(Helpers::url('/track')) ?>">Track order</a>
            <button type="button" class="button outline" id="pbSuccessBackBtn">Back to menu</button>
        </div>
    </section>

    <!-- Mobile Cart Drawer -->
    <div class="drawer-backdrop d-none" id="pbMobileDrawerBackdrop">
        <aside class="mobile-drawer" id="pbMobileDrawerPanel">
            <button type="button" class="drawer-close" id="pbMobileDrawerClose" aria-label="Close cart">
                <?= Helpers::icon('close') ?>
            </button>
            <h2>Your order</h2>
            <div class="cart-items" id="pbMobileCartBody"></div>
            <div id="pbMobileCartTotals"></div>
            <div id="pbMobileCartAlert" class="cart-warning-box d-none"></div>
            <?php if (!$restaurantStatus['is_open']): ?>
                <div class="cart-warning-box" role="alert">
                    Kitchen is currently closed (<?= Helpers::e($restaurantStatus['today_hours']) ?>).
                </div>
            <?php endif; ?>
            <button type="button"
                    class="button primary full pb-open-checkout-btn"
                    id="pbMobileCheckoutBtn"
                    disabled>
                Checkout &middot; Rp 0
            </button>
        </aside>
    </div>

    <!-- Product Detail Modal -->
    <div class="modal-backdrop d-none" id="pbProductDetailModal" role="dialog" aria-modal="true" aria-labelledby="pbDetailName">
        <div class="checkout-modal">
            <div class="modal-head" style="margin-bottom: 16px;">
                <div>
                    <p class="kicker" id="pbDetailCat" style="margin-bottom: 6px;"></p>
                    <h2 id="pbDetailName" style="font-size: 22px;"></h2>
                </div>
                <button type="button" id="pbDetailCloseBtn" aria-label="Close">
                    <?= Helpers::icon('close') ?>
                </button>
            </div>
            <div class="detail-modal-image">
                <img id="pbDetailImg" src="<?= Helpers::e(Helpers::asset('assets/probite-hero.png')) ?>" alt="">
            </div>
            <div id="pbDetailLabels" style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px;"></div>
            <p class="detail-modal-desc" id="pbDetailDesc"></p>
            <div class="detail-nutrition-pills" id="pbDetailNutrition"></div>
            <div class="detail-note">
                <?= Helpers::e($restaurant['nutrition_note']) ?>
            </div>
            <button type="button" class="button primary full large" id="pbDetailAddBtn">
                Add to order
            </button>
        </div>
    </div>

    <!-- Checkout Modal (Figma Design + PHP CheckoutService validation) -->
    <div class="modal-backdrop d-none" id="pbCheckoutModal" role="dialog" aria-modal="true" aria-labelledby="pbCheckoutModalTitle">
        <div class="checkout-modal">
            <div class="modal-head">
                <div>
                    <p class="kicker">Pickup &amp; dine-in order</p>
                    <h2 id="pbCheckoutModalTitle">Checkout</h2>
                </div>
                <button type="button" id="pbCheckoutCloseBtn" aria-label="Close">
                    <?= Helpers::icon('close') ?>
                </button>
            </div>

            <div id="pbCheckoutError" class="form-error-box d-none"></div>

            <form id="pbCheckoutForm" novalidate>
                <div class="form-row">
                    <label class="field-label">
                        Full name *
                        <input type="text" id="coCustomerName" maxlength="100" required placeholder="Your name">
                    </label>
                    <label class="field-label">
                        WhatsApp number
                        <input type="tel" id="coWhatsapp" maxlength="20" inputmode="tel" placeholder="08xx xxxx xxxx">
                    </label>
                </div>

                <div class="field-label" style="display:grid;gap:9px;font-size:12px;font-weight:600;">
                    <span>Payment method *</span>
                    <div class="payment-options">
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="Bayar di Kasir" checked>
                            <span>Pay at cashier</span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="Bayar di Tempat">
                            <span>Pay at table</span>
                        </label>
                    </div>
                </div>

                <div class="checkout-total tabular-nums">
                    <span>Total due</span>
                    <strong id="coTotalDue">Rp 0</strong>
                </div>

                <button class="button primary full large" type="submit" id="pbConfirmSubmitBtn">
                    Place order
                </button>
            </form>
        </div>
    </div>
</main>

<script id="pbInitialCatalogData" type="application/json">
<?= json_encode(array_map(static function (array $p): array {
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
        'nutrition' => $p['nutrition'],
        'labels' => $p['labels'],
    ];
}, $productsFlat), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
</script>
