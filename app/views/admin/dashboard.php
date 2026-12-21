<?php
$activeQueueOrders = array_values(array_filter(
    $recentOrders ?? [],
    static fn (array $o): bool => in_array($o['order_status'], ['Baru', 'Diproses', 'Siap'], true)
));
$readyOrders = array_values(array_filter(
    $recentOrders ?? [],
    static fn (array $o): bool => $o['order_status'] === 'Siap'
));
$nowServingQueue = !empty($readyOrders)
    ? '#' . $readyOrders[0]['queue_number']
    : ($metrics['current_order_number'] !== '-' ? '#' . $metrics['current_order_number'] : '—');
?>
<header class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-end gap-2 mb-4">
    <div>
        <p class="kicker">Probite Corner &middot; <?= Helpers::e($metrics['date']) ?></p>
        <h1 class="mb-0" style="font-size: 30px;">Overview</h1>
    </div>
    <div class="open-label <?= $restaurantStatus['is_open'] ? '' : 'is-closed' ?>">
        <span></span>
        <?= $restaurantStatus['is_open'] ? 'Restaurant open' : 'Restaurant closed' ?>
    </div>
</header>

<div class="metrics">
    <?php if ($adminUser['role'] === 'Owner' && array_key_exists('revenue', $metrics)): ?>
        <div class="pb-metric-highlight">
            <span>Today&rsquo;s revenue</span>
            <strong class="tabular-nums"><?= Helpers::e(Helpers::formatRupiah((int) $metrics['revenue'])) ?></strong>
            <small>Completed (Disajikan) orders today</small>
        </div>
    <?php endif; ?>

    <div>
        <span>Active orders</span>
        <strong class="tabular-nums"><?= (int) $metrics['active_orders'] ?></strong>
        <small><?= (int) $metrics['completed_transactions'] ?> served today</small>
    </div>

    <?php if ($adminUser['role'] === 'Owner' && array_key_exists('avg_transaction', $metrics)): ?>
        <div>
            <span>Average order</span>
            <strong class="tabular-nums"><?= Helpers::e(Helpers::formatRupiah((int) $metrics['avg_transaction'])) ?></strong>
            <small>Revenue per served order</small>
        </div>
    <?php endif; ?>

    <div>
        <span>Latest queue</span>
        <strong class="tabular-nums"><?= $metrics['current_order_number'] !== '-' ? '#' . Helpers::e($metrics['current_order_number']) : '—' ?></strong>
        <small>Last issued queue today</small>
    </div>

    <div>
        <span>Menu availability</span>
        <strong class="tabular-nums"><?= (int) $metrics['available_menus'] ?> / <?= (int) $metrics['total_active_menus'] ?></strong>
        <small>Dishes ready to order</small>
    </div>
</div>

<div class="admin-grid">
    <section class="pb-admin-card">
        <div class="pb-admin-card-header d-flex justify-content-between align-items-center">
            <h2 class="h6 fw-bold mb-0">Recent orders today</h2>
            <a href="<?= Helpers::e(Helpers::url('/admin/orders')) ?>" class="small pb-link-red">View all &rarr;</a>
        </div>
        <div class="table-responsive">
            <table class="table pb-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Queue</th>
                        <th>Customer</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentOrders)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-secondary small">No orders placed today yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentOrders as $ord): ?>
                            <tr>
                                <td class="fw-bold tabular-nums">#<?= Helpers::e($ord['queue_number']) ?></td>
                                <td>
                                    <div class="fw-medium text-dark"><?= Helpers::e($ord['customer_name']) ?></div>
                                    <div class="text-muted" style="font-size: 0.74rem;"><?= (int) $ord['total_items'] ?> items &middot; <?= Helpers::e($ord['order_code']) ?></div>
                                </td>
                                <td class="fw-semibold tabular-nums"><?= Helpers::e(Helpers::formatRupiah((int) $ord['total'])) ?></td>
                                <td>
                                    <span class="pb-pay-badge" data-payment="<?= Helpers::e($ord['payment_status']) ?>">
                                        <?= Helpers::e($ord['payment_status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="pb-order-badge" data-status="<?= Helpers::e($ord['order_status']) ?>">
                                        <?= Helpers::e($ord['order_status']) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-light border btn-sm pb-view-order-btn" data-order-id="<?= (int) $ord['id'] ?>">
                                        View
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="pb-admin-card p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h6 fw-bold mb-0">Live queue</h2>
            <a href="<?= Helpers::e(Helpers::url('/admin/queue')) ?>" class="small pb-link-red"><?= (int) $metrics['active_orders'] ?> active &rarr;</a>
        </div>
        <div class="now-serving">
            <span>Now serving / latest</span>
            <strong class="tabular-nums"><?= Helpers::e($nowServingQueue) ?></strong>
        </div>
        <?php if (empty($activeQueueOrders)): ?>
            <div class="text-center py-3 text-secondary small">No active orders in queue.</div>
        <?php else: ?>
            <?php foreach (array_slice($activeQueueOrders, 0, 5) as $qOrd): ?>
                <div class="queue-row">
                    <span class="text-dark fw-semibold tabular-nums">#<?= Helpers::e($qOrd['queue_number']) ?> &middot; <?= Helpers::e($qOrd['order_status']) ?></span>
                    <span><?= Helpers::e($qOrd['customer_name']) ?></span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>
