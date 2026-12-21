<main>
    <section class="hero">
        <div class="shell hero-grid">
            <div class="hero-copy">
                <div class="open-label <?= $restaurantStatus['is_open'] ? '' : 'is-closed' ?>">
                    <span></span>
                    <?= $restaurantStatus['is_open']
                        ? 'Open today &middot; ' . Helpers::e($restaurantStatus['today_hours'])
                        : 'Closed now &middot; ' . Helpers::e($restaurantStatus['today_hours']) ?>
                </div>
                <h1>
                    Your health deserves<br>
                    better flavour.
                </h1>
                <p>
                    Balanced Indonesian comfort food with generous protein, prepared fresh for dine-in or pickup.
                </p>
                <div class="hero-actions">
                    <a class="button primary large" href="<?= Helpers::e(Helpers::url('/order')) ?>">
                        Explore the menu <?= Helpers::icon('arrow') ?>
                    </a>
                    <a class="text-link" href="#visit">
                        Visit us
                    </a>
                </div>
            </div>
            <div class="hero-image">
                <img src="<?= Helpers::e(Helpers::asset('assets/probite-hero.png')) ?>" alt="Grilled chicken rice bowl with vegetables and sambal">
            </div>
        </div>
    </section>

    <section class="menu-section shell">
        <div class="section-heading">
            <div>
                <p class="kicker">Popular today</p>
                <h2>Customer favourites</h2>
            </div>
            <a class="text-link arrow-link" href="<?= Helpers::e(Helpers::url('/order')) ?>">
                See full menu <?= Helpers::icon('arrow', 18) ?>
            </a>
        </div>
        <div class="menu-grid featured">
            <?php foreach ($featuredProducts as $prod): ?>
                <?php
                    $isSoldOut = $prod['availability'] === 'Sold Out';
                    $disabledAdd = $isSoldOut || !$restaurantStatus['is_open'];
                    $nutLine = Helpers::formatCardNutrition($prod);
                ?>
                <article class="food-card <?= $isSoldOut ? 'sold-out' : '' ?>">
                    <a class="food-image" href="<?= Helpers::e(Helpers::url('/order')) ?>">
                        <img src="<?= Helpers::e(Helpers::asset($prod['image_path'])) ?>" alt="<?= Helpers::e($prod['name']) ?>" loading="lazy">
                        <?php if ($isSoldOut): ?>
                            <span class="sold-label">Sold out</span>
                        <?php endif; ?>
                    </a>
                    <div class="food-info">
                        <span class="category"><?= Helpers::e($prod['category_name']) ?></span>
                        <h3><a href="<?= Helpers::e(Helpers::url('/order')) ?>"><?= Helpers::e($prod['name']) ?></a></h3>
                        <div class="food-bottom">
                            <div>
                                <strong class="tabular-nums"><?= Helpers::e(Helpers::formatRupiah((int) $prod['price'])) ?></strong>
                                <?php if ($nutLine !== ''): ?>
                                    <small><?= Helpers::e($nutLine) ?></small>
                                <?php endif; ?>
                            </div>
                            <button type="button"
                                    class="food-add-btn"
                                    <?= $disabledAdd ? 'disabled' : '' ?>
                                    aria-label="Add <?= Helpers::e($prod['name']) ?>"
                                    data-home-add-product='<?= Helpers::e(json_encode([
                                        'id' => (int) $prod['id'],
                                        'name' => (string) $prod['name'],
                                        'price' => (int) $prod['price'],
                                        'availability' => (string) $prod['availability'],
                                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>'>
                                <?= Helpers::icon('plus', 19) ?>
                            </button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="status-band <?= $restaurantStatus['is_open'] ? '' : 'is-closed' ?>">
        <div class="shell status-inner">
            <div class="status-copy">
                <span class="live-dot"></span>
                <div>
                    <strong id="qsRestaurantStatus"><?= $restaurantStatus['is_open'] ? 'Kitchen is open' : 'Kitchen is closed' ?></strong>
                    <span id="qsAvailCount">
                        <?= $restaurantStatus['is_open']
                            ? 'Usually ready in 15–20 minutes &middot; ' . (int) $availability['available_count'] . '/' . (int) $availability['total_active'] . ' dishes available'
                            : 'Hours today: ' . Helpers::e($restaurantStatus['today_hours']) ?>
                    </span>
                </div>
            </div>
            <div class="queue">
                <span>Now serving</span>
                <strong class="tabular-nums" id="qsLastReady">
                    <?= $queueSummary['last_ready_queue'] !== '-' ? '#' . Helpers::e($queueSummary['last_ready_queue']) : '—' ?>
                </strong>
                <span class="divider"></span>
                <span>In queue</span>
                <strong class="tabular-nums" id="qsActiveCount"><?= (int) $queueSummary['active_queue_count'] ?> orders</strong>
            </div>
            <a class="button light" href="<?= Helpers::e(Helpers::url('/track')) ?>">
                Track your order
            </a>
        </div>
    </section>

    <section class="shell story">
        <div class="story-image">
            <img src="<?= Helpers::e(Helpers::asset('assets/images/story-interior.jpg')) ?>" alt="Warm and comfortable restaurant interior" loading="lazy">
        </div>
        <div class="story-copy">
            <p class="kicker">Our kitchen</p>
            <h2>Everyday food, thoughtfully prepared.</h2>
            <p>Fresh ingredients, familiar flavours, and portions that leave you feeling good.</p>
            <a class="text-link arrow-link" href="#visit">
                Visit us <?= Helpers::icon('arrow', 18) ?>
            </a>
        </div>
    </section>
</main>
