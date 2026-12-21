<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-end gap-2 mb-4">
    <div>
        <p class="kicker">Probite Corner</p>
        <h1 class="mb-1" style="font-size: 30px;">Orders</h1>
        <div class="small text-secondary">Manage payments, kitchen status transitions, and transaction history by date.</div>
    </div>
</div>

<div class="pb-admin-card mb-4">
    <div class="p-3">
        <form method="get" action="<?= Helpers::e(Helpers::url('/admin/orders')) ?>" class="row g-2 align-items-end">
            <div class="col-sm-4 col-md-3">
                <label class="form-label small fw-semibold mb-1">Tanggal</label>
                <input type="date" name="date" class="form-control form-control-sm" value="<?= Helpers::e($filterDate) ?>">
            </div>
            <div class="col-sm-4 col-md-3">
                <label class="form-label small fw-semibold mb-1">Status Pesanan</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <?php foreach (['Baru', 'Diproses', 'Siap', 'Disajikan', 'Dibatalkan'] as $st): ?>
                        <option value="<?= Helpers::e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= Helpers::e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-4 col-md-4">
                <label class="form-label small fw-semibold mb-1">Cari No. Antrean / Kode</label>
                <input type="search" name="q" class="form-control form-control-sm" value="<?= Helpers::e($filterSearch) ?>" placeholder="Contoh: 001 atau <?= Helpers::e(str_replace('-', '', $todayDate)) ?>-001">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn pb-btn-primary btn-sm flex-fill">Filter</button>
                <a href="<?= Helpers::e(Helpers::url('/admin/orders')) ?>" class="btn btn-light border btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="pb-admin-card">
    <div class="table-responsive">
        <table class="table pb-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Antrean</th>
                    <th>Waktu</th>
                    <th>Pelanggan</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-secondary small">Tidak ada pesanan yang cocok dengan filter.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): ?>
                        <?php
                            $isFinal = in_array($ord['order_status'], ['Disajikan', 'Dibatalkan'], true);
                            $nextNormal = match ($ord['order_status']) {
                                'Baru' => 'Diproses',
                                'Diproses' => 'Siap',
                                'Siap' => 'Disajikan',
                                default => null,
                            };
                        ?>
                        <tr data-order-row="<?= (int) $ord['id'] ?>">
                            <td>
                                <div class="fw-bold tabular-nums">#<?= Helpers::e($ord['queue_number']) ?></div>
                                <div class="text-muted" style="font-size: 0.72rem;"><?= Helpers::e($ord['order_code']) ?></div>
                            </td>
                            <td class="small text-secondary tabular-nums"><?= Helpers::e(substr((string) $ord['created_at'], 11, 5)) ?> WIB</td>
                            <td>
                                <div class="fw-medium text-dark"><?= Helpers::e($ord['customer_name']) ?></div>
                                <?php if (!empty($ord['whatsapp'])): ?>
                                    <div class="text-muted" style="font-size: 0.75rem;"><?= Helpers::e($ord['whatsapp']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold tabular-nums"><?= Helpers::e(Helpers::formatRupiah((int) $ord['total'])) ?></div>
                                <div class="text-muted" style="font-size: 0.72rem;"><?= Helpers::e($ord['payment_method']) ?></div>
                            </td>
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
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                    <?php if ($ord['payment_status'] === 'Belum Dibayar' && !$isFinal): ?>
                                        <button type="button" class="btn btn-outline-success btn-sm pb-mark-paid-btn" data-order-id="<?= (int) $ord['id'] ?>">
                                            Tandai Lunas
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($nextNormal !== null): ?>
                                        <?php $needPaid = ($nextNormal === 'Disajikan' && $ord['payment_status'] !== 'Lunas'); ?>
                                        <button type="button"
                                                class="btn pb-btn-primary btn-sm pb-status-btn"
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
                                            Batalkan
                                        </button>
                                    <?php endif; ?>

                                    <button type="button" class="btn btn-light border btn-sm pb-view-order-btn" data-order-id="<?= (int) $ord['id'] ?>">
                                        Detail
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
