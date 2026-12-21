<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-end gap-2 mb-4">
    <div>
        <p class="kicker">Probite Corner</p>
        <h1 class="mb-1" style="font-size: 30px;">Queue</h1>
        <div class="small text-secondary">Date <?= Helpers::e($todayDate) ?> (WIB) &middot; Ascending queue order (001, 002, ...)</div>
    </div>
    <button type="button" class="btn btn-light border btn-sm" onclick="window.location.reload()">
        <i class="bi bi-arrow-clockwise me-1"></i>Refresh
    </button>
</div>

<div class="d-flex flex-wrap gap-2 mb-4">
    <?php
    $tabs = ['' => 'Semua', 'Baru' => 'Baru', 'Diproses' => 'Diproses', 'Siap' => 'Siap', 'Disajikan' => 'Disajikan', 'Dibatalkan' => 'Dibatalkan'];
    foreach ($tabs as $val => $label):
        $cntKey = $val === '' ? 'Semua' : $val;
        $isActive = $filterStatus === $val;
    ?>
        <a href="<?= Helpers::e(Helpers::url('/admin/queue' . ($val !== '' ? '?status=' . urlencode($val) : ''))) ?>"
           class="pb-queue-tab <?= $isActive ? 'active' : '' ?>">
            <span><?= Helpers::e($label) ?></span>
            <span class="pb-queue-tab-count tabular-nums"><?= (int) ($statusCounts[$cntKey] ?? 0) ?></span>
        </a>
    <?php endforeach; ?>
</div>

<?php if (empty($orders)): ?>
    <div class="pb-admin-card p-5 text-center text-secondary small">
        Belum ada pesanan pada kategori antrean ini untuk hari ini.
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($orders as $ord): ?>
            <?php
                $isFinal = in_array($ord['order_status'], ['Disajikan', 'Dibatalkan'], true);
                $nextNormal = match ($ord['order_status']) {
                    'Baru' => 'Diproses',
                    'Diproses' => 'Siap',
                    'Siap' => 'Disajikan',
                    default => null,
                };
                $needPaid = ($nextNormal === 'Disajikan' && $ord['payment_status'] !== 'Lunas');
            ?>
            <div class="col-md-6 col-xl-4">
                <div class="pb-queue-card h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <div class="pb-queue-number tabular-nums">#<?= Helpers::e($ord['queue_number']) ?></div>
                            <div class="small text-secondary"><?= Helpers::e(substr((string) $ord['created_at'], 11, 5)) ?> WIB</div>
                        </div>
                        <div class="text-end d-grid gap-1">
                            <span class="pb-order-badge" data-status="<?= Helpers::e($ord['order_status']) ?>">
                                <?= Helpers::e($ord['order_status']) ?>
                            </span>
                            <span class="pb-pay-badge" data-payment="<?= Helpers::e($ord['payment_status']) ?>">
                                <?= Helpers::e($ord['payment_status']) ?>
                            </span>
                        </div>
                    </div>

                    <div class="border-top border-bottom py-2 my-2 small">
                        <div class="fw-semibold text-dark"><?= Helpers::e($ord['customer_name']) ?></div>
                        <div class="text-secondary d-flex justify-content-between mt-1">
                            <span><?= (int) $ord['total_items'] ?> item &middot; <?= Helpers::e($ord['payment_method']) ?></span>
                            <strong class="text-dark tabular-nums"><?= Helpers::e(Helpers::formatRupiah((int) $ord['total'])) ?></strong>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-auto pt-1">
                        <?php if ($ord['payment_status'] === 'Belum Dibayar' && !$isFinal): ?>
                            <button type="button" class="btn btn-outline-success btn-sm flex-fill pb-mark-paid-btn" data-order-id="<?= (int) $ord['id'] ?>">
                                Lunas
                            </button>
                        <?php endif; ?>

                        <?php if ($nextNormal !== null): ?>
                            <button type="button"
                                    class="btn pb-btn-primary btn-sm flex-fill pb-status-btn"
                                    data-order-id="<?= (int) $ord['id'] ?>"
                                    data-target-status="<?= Helpers::e($nextNormal) ?>"
                                    <?= $needPaid ? 'disabled title="Pembayaran harus Lunas sebelum Disajikan"' : '' ?>>
                                &rarr; <?= Helpers::e($nextNormal) ?>
                            </button>
                        <?php endif; ?>

                        <?php if (!$isFinal): ?>
                            <button type="button"
                                    class="btn btn-outline-danger btn-sm pb-status-btn"
                                    data-order-id="<?= (int) $ord['id'] ?>"
                                    data-target-status="Dibatalkan">
                                Batal
                            </button>
                        <?php endif; ?>

                        <button type="button" class="btn btn-light border btn-sm pb-view-order-btn" data-order-id="<?= (int) $ord['id'] ?>">
                            Detail
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
