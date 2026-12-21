<?php $extraScripts = ['assets/js/receipt.js']; ?>
<main class="receipt-page-wrap">
    <?php if (!$order): ?>
        <div class="tracking-card" style="text-align: center; padding: 56px 28px;">
            <p class="kicker">Digital receipt</p>
            <h1 style="font-size: 30px; margin: 0 0 12px;">Order not found</h1>
            <p style="color: var(--subtle); font-size: 14px; line-height: 1.6; max-width: 420px; margin: 0 auto 26px;">
                Digital receipts are available for active and completed orders placed today. Cancelled orders or receipts from previous days are not shown.
            </p>
            <div class="success-actions">
                <a href="<?= Helpers::e(Helpers::url('/order')) ?>" class="button primary">Explore menu</a>
                <a href="<?= Helpers::e(Helpers::url('/track')) ?>" class="button outline">Track order</a>
            </div>
        </div>
    <?php else: ?>
        <?php
            $steps = ['Baru', 'Diproses', 'Siap', 'Disajikan'];
            $curIdx = array_search($order['order_status'], $steps, true);
            if ($curIdx === false) {
                $curIdx = 0;
            }
            $pct = (int) round(($curIdx / 3) * 100);
        ?>
        <div class="tracking-card"
             id="pbReceiptContainer"
             data-queue="<?= Helpers::e($order['queue_number']) ?>"
             data-order-status="<?= Helpers::e($order['order_status']) ?>">

            <div class="tracking-top">
                <div>
                    <p class="kicker" style="margin-bottom: 6px;">Digital receipt</p>
                    <h1 style="font-size: 26px; margin: 0 0 6px;" id="rcStatusHeadline">
                        <?php
                        echo match ($order['order_status']) {
                            'Baru' => 'Order received',
                            'Diproses' => 'Preparing your meal',
                            'Siap' => 'Ready for pickup',
                            'Disajikan' => 'Order served',
                            default => Helpers::e($order['order_status']),
                        };
                        ?>
                    </h1>
                    <span class="tabular-nums"><?= Helpers::e($order['order_code']) ?> &middot; <?= Helpers::e($order['order_date']) ?></span>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px;">
                        <span class="pb-order-badge" id="rcOrderStatusBadge" data-status="<?= Helpers::e($order['order_status']) ?>">
                            <?= Helpers::e($order['order_status']) ?>
                        </span>
                        <span class="pb-pay-badge" id="rcPaymentStatusBadge" data-payment="<?= Helpers::e($order['payment_status']) ?>">
                            <?= Helpers::e($order['payment_status']) ?>
                        </span>
                    </div>
                </div>
                <div class="tracking-queue-box tabular-nums">
                    <small>Queue</small>
                    #<?= Helpers::e($order['queue_number']) ?>
                </div>
            </div>

            <div class="progress" id="rcStepper">
                <?php foreach ($steps as $idx => $step): ?>
                    <span class="rc-step-dot <?= $idx <= $curIdx ? 'done' : '' ?>" data-step="<?= Helpers::e($step) ?>"></span>
                <?php endforeach; ?>
                <i id="rcProgressFill" style="width: <?= $pct ?>%;"></i>
            </div>
            <div class="progress-labels">
                <span class="rc-step-label <?= $curIdx === 0 ? 'active' : '' ?>">Received</span>
                <span class="rc-step-label <?= $curIdx === 1 ? 'active' : '' ?>">Preparing</span>
                <span class="rc-step-label <?= $curIdx === 2 ? 'active' : '' ?>">Ready</span>
                <span class="rc-step-label <?= $curIdx === 3 ? 'active' : '' ?>">Served</span>
            </div>

            <div class="tracking-note">
                <?= Helpers::icon('clock') ?>
                <span>
                    <strong>Show queue #<?= Helpers::e($order['queue_number']) ?> at the counter</strong>
                    <em style="font-style:normal;" id="rcPollNotice">Status refreshes automatically every 7 seconds.</em>
                </span>
            </div>

            <div class="tracking-meta-list">
                <div class="tracking-meta-row">
                    <span>Customer</span>
                    <strong><?= Helpers::e($order['customer_name']) ?></strong>
                </div>
                <div class="tracking-meta-row">
                    <span>Payment method</span>
                    <span><?= Helpers::e($order['payment_method']) ?></span>
                </div>
            </div>

            <div class="tracking-items-list">
                <?php foreach ($order['items'] as $item): ?>
                    <div class="tracking-item-row">
                        <div>
                            <strong><?= (int) $item['quantity'] ?>&times; <?= Helpers::e($item['product_name_snapshot']) ?></strong>
                            <small class="tabular-nums"><?= Helpers::e(Helpers::formatRupiah((int) $item['unit_price_snapshot'])) ?> each</small>
                            <?php if (!empty($item['note'])): ?>
                                <small style="font-style: italic;">Note: <?= Helpers::e($item['note']) ?></small>
                            <?php endif; ?>
                        </div>
                        <strong class="tabular-nums" style="white-space: nowrap;">
                            <?= Helpers::e(Helpers::formatRupiah((int) $item['line_subtotal'])) ?>
                        </strong>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="totals tabular-nums" style="margin-top: 20px;">
                <div>
                    <span>Subtotal</span>
                    <span><?= Helpers::e(Helpers::formatRupiah((int) $order['subtotal'])) ?></span>
                </div>
                <div>
                    <span>Tax</span>
                    <span><?= Helpers::e(Helpers::formatRupiah((int) $order['tax_amount'])) ?></span>
                </div>
                <div class="total">
                    <strong>Total</strong>
                    <strong><?= Helpers::e(Helpers::formatRupiah((int) $order['total'])) ?></strong>
                </div>
            </div>

            <div class="success-actions" style="margin-top: 16px;">
                <a href="<?= Helpers::e(Helpers::url('/order')) ?>" class="button primary">Order again</a>
                <a href="<?= Helpers::e(Helpers::url('/')) ?>" class="button outline">Back to home</a>
            </div>
        </div>
    <?php endif; ?>
</main>
