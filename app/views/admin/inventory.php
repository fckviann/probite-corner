<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-end gap-2 mb-4">
    <div>
        <p class="kicker">Probite Corner</p>
        <h1 class="mb-1" style="font-size: 30px;">Inventory</h1>
        <div class="small text-secondary">Update live dish availability (<strong>Tersedia</strong> / <strong>Sold Out</strong>) in real time.</div>
    </div>
    <div class="d-flex gap-2 small">
        <span class="pb-avail-pill is-avail px-3 py-2" id="invAvailBadge">
            Tersedia: <?= (int) $availability['available_count'] ?>
        </span>
        <span class="pb-avail-pill is-soldout px-3 py-2" id="invSoldOutBadge">
            Sold Out: <?= (int) $availability['sold_out_count'] ?>
        </span>
    </div>
</div>

<div class="pb-admin-card mb-3">
    <div class="p-3 row g-2 align-items-center">
        <div class="col-sm-6 col-md-5">
            <input type="search" id="invSearchInput" class="form-control form-control-sm" placeholder="Cari nama produk...">
        </div>
        <div class="col-sm-6 col-md-4">
            <select id="invCategoryFilter" class="form-select form-select-sm">
                <option value="all">Semua Kategori</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>"><?= Helpers::e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</div>

<div class="pb-admin-card">
    <div class="table-responsive">
        <table class="table pb-table align-middle mb-0" id="invTable">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Status Saat Ini</th>
                    <th class="text-end">Ubah Ketersediaan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $prod): ?>
                    <?php $isAvail = $prod['availability'] === 'Tersedia'; ?>
                    <tr data-inv-row
                        data-cat-id="<?= (int) $prod['category_id'] ?>"
                        data-name="<?= Helpers::e(strtolower($prod['name'])) ?>">
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <img src="<?= Helpers::e(Helpers::asset($prod['image_path'])) ?>" alt="<?= Helpers::e($prod['name']) ?>" class="pb-admin-thumb">
                                <div>
                                    <div class="fw-semibold text-dark"><?= Helpers::e($prod['name']) ?></div>
                                    <div class="text-muted" style="font-size: 0.74rem;"><?= Helpers::e($prod['code']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="small"><?= Helpers::e($prod['category_name']) ?></td>
                        <td class="small fw-semibold tabular-nums"><?= Helpers::e(Helpers::formatRupiah((int) $prod['price'])) ?></td>
                        <td>
                            <span class="pb-avail-pill <?= $isAvail ? 'is-avail' : 'is-soldout' ?>" id="invStatusPill-<?= (int) $prod['id'] ?>">
                                <?= Helpers::e($prod['availability']) ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <div class="form-check form-switch d-inline-flex align-items-center gap-2 justify-content-end mb-0">
                                <input class="form-check-input pb-inv-switch" type="checkbox" role="switch"
                                       id="invSwitch-<?= (int) $prod['id'] ?>"
                                       data-product-id="<?= (int) $prod['id'] ?>"
                                       <?= $isAvail ? 'checked' : '' ?>>
                                <label class="form-check-label small text-secondary" for="invSwitch-<?= (int) $prod['id'] ?>">
                                    <?= $isAvail ? 'Tersedia' : 'Sold Out' ?>
                                </label>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
