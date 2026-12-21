<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-end gap-2 mb-4">
    <div>
        <p class="kicker">Probite Corner</p>
        <h1 class="mb-1" style="font-size: 30px;">Menu</h1>
        <div class="small text-secondary">
            <?= $isOwner ? 'Manage products, categories, nutrition metadata, local photos, and menu labels.' : 'Read-only catalog view for Staff.' ?>
        </div>
    </div>
    <?php if (!$isOwner): ?>
        <span class="badge bg-light text-secondary border px-3 py-2">Read-Only (Staff)</span>
    <?php endif; ?>
</div>

<?php if (!empty($flashSuccess)): ?>
    <div class="alert alert-success py-2 px-3 small"><?= Helpers::e($flashSuccess) ?></div>
<?php endif; ?>
<?php if (!empty($flashError)): ?>
    <div class="alert alert-danger py-2 px-3 small"><?= Helpers::e($flashError) ?></div>
<?php endif; ?>

<ul class="nav nav-tabs pb-admin-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link <?= $activeTab === 'products' ? 'active' : '' ?>" href="<?= Helpers::e(Helpers::url('/admin/menu?tab=products')) ?>">
            Produk (<?= count($products) ?>)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $activeTab === 'categories' ? 'active' : '' ?>" href="<?= Helpers::e(Helpers::url('/admin/menu?tab=categories')) ?>">
            Kategori (<?= count($categories) ?>)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $activeTab === 'labels' ? 'active' : '' ?>" href="<?= Helpers::e(Helpers::url('/admin/menu?tab=labels')) ?>">
            Label (<?= count($labels) ?>)
        </a>
    </li>
</ul>

<?php if ($activeTab === 'products'): ?>
    <div class="pb-admin-card">
        <div class="pb-admin-card-header d-flex justify-content-between align-items-center">
            <h2 class="h6 fw-bold mb-0">Daftar Produk Aktif</h2>
            <?php if ($isOwner): ?>
                <button type="button" class="btn pb-btn-primary btn-sm" id="pbBtnAddProduct">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Produk
                </button>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="table pb-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Nutrisi</th>
                        <th>Status</th>
                        <?php if ($isOwner): ?><th class="text-end">Aksi</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $prod): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?= Helpers::e(Helpers::asset($prod['image_path'])) ?>" alt="<?= Helpers::e($prod['name']) ?>" class="pb-admin-thumb">
                                    <div>
                                        <div class="fw-semibold text-dark"><?= Helpers::e($prod['name']) ?></div>
                                        <div class="text-muted" style="font-size: 0.74rem;"><?= Helpers::e($prod['code']) ?></div>
                                        <?php if (!empty($prod['labels'])): ?>
                                            <div class="d-flex flex-wrap gap-1 mt-1">
                                                <?php foreach ($prod['labels'] as $lbl): ?>
                                                    <span class="pb-global-label"><?= Helpers::e($lbl['name']) ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="small"><?= Helpers::e($prod['category_name']) ?></td>
                            <td class="fw-semibold tabular-nums small"><?= Helpers::e(Helpers::formatRupiah((int) $prod['price'])) ?></td>
                            <td class="small">
                                <?php foreach ($prod['nutrition'] as $nut): ?>
                                    <span class="d-inline-block me-2 text-secondary"><?= Helpers::e($nut['text']) ?></span>
                                <?php endforeach; ?>
                            </td>
                            <td>
                                <span class="pb-avail-pill <?= $prod['availability'] === 'Tersedia' ? 'is-avail' : 'is-soldout' ?>">
                                    <?= Helpers::e($prod['availability']) ?>
                                </span>
                            </td>
                            <?php if ($isOwner): ?>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-light border btn-sm pb-edit-product-btn"
                                            data-product='<?= Helpers::e(json_encode([
                                                'id' => (int) $prod['id'],
                                                'category_id' => (int) $prod['category_id'],
                                                'code' => $prod['code'],
                                                'name' => $prod['name'],
                                                'description' => $prod['description'] ?? '',
                                                'price' => (int) $prod['price'],
                                                'availability' => $prod['availability'],
                                                'protein_g' => $prod['protein_g'],
                                                'calories_kcal' => $prod['calories_kcal'],
                                                'added_sugar_g' => $prod['added_sugar_g'],
                                                'label_ids' => array_map(static fn ($l) => (int) $l['id'], $prod['labels']),
                                            ])) ?>'>
                                        Edit
                                    </button>
                                    <form method="post" action="<?= Helpers::e(Helpers::url('/admin/menu/products/' . (int) $prod['id'] . '/delete')) ?>"
                                          class="d-inline" onsubmit="return confirm('Hapus produk ini dari katalog aktif? (Soft delete, tidak dapat di-restore)');">
                                        <?= Csrf::field() ?>
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($activeTab === 'categories'): ?>
    <div class="pb-admin-card">
        <div class="pb-admin-card-header d-flex justify-content-between align-items-center">
            <h2 class="h6 fw-bold mb-0">Daftar Kategori</h2>
            <?php if ($isOwner): ?>
                <button type="button" class="btn pb-btn-primary btn-sm" id="pbBtnAddCategory">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Kategori
                </button>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="table pb-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Urutan</th>
                        <th>Nama Kategori</th>
                        <th>Tipe Nutrisi</th>
                        <th>Produk Aktif</th>
                        <th>Total Relasi Produk</th>
                        <?php if ($isOwner): ?><th class="text-end">Aksi</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td class="tabular-nums"><?= (int) $cat['sort_order'] ?></td>
                            <td class="fw-semibold text-dark"><?= Helpers::e($cat['name']) ?></td>
                            <td class="small">
                                <?= (int) $cat['is_beverage'] === 1 ? 'Minuman (Protein, Kalori, Added Sugar)' : 'Makanan (Protein & Kalori saja)' ?>
                            </td>
                            <td class="tabular-nums"><?= (int) $cat['active_product_count'] ?></td>
                            <td class="tabular-nums text-secondary small"><?= (int) $cat['total_linked_product_count'] ?></td>
                            <?php if ($isOwner): ?>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-light border btn-sm pb-edit-category-btn"
                                            data-category='<?= Helpers::e(json_encode([
                                                'id' => (int) $cat['id'],
                                                'name' => $cat['name'],
                                                'is_beverage' => (int) $cat['is_beverage'],
                                                'sort_order' => (int) $cat['sort_order'],
                                            ])) ?>'>
                                        Edit
                                    </button>
                                    <form method="post" action="<?= Helpers::e(Helpers::url('/admin/menu/categories/' . (int) $cat['id'] . '/delete')) ?>"
                                          class="d-inline" onsubmit="return confirm('Hapus kategori ini?');">
                                        <?= Csrf::field() ?>
                                        <button type="submit" class="btn btn-outline-danger btn-sm"
                                                <?= (int) $cat['total_linked_product_count'] > 0 ? 'title="Masih memiliki produk terkait (termasuk soft-deleted)"' : '' ?>>
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php else: ?>
    <div class="pb-admin-card">
        <div class="pb-admin-card-header d-flex justify-content-between align-items-center">
            <h2 class="h6 fw-bold mb-0">Daftar Label Menu (Satu Gaya Global)</h2>
            <?php if ($isOwner): ?>
                <button type="button" class="btn pb-btn-primary btn-sm" id="pbBtnAddLabel">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Label
                </button>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="table pb-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Preview Gaya Global</th>
                        <th>Nama Label</th>
                        <th>Dipakai Produk Aktif</th>
                        <?php if ($isOwner): ?><th class="text-end">Aksi</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($labels as $lbl): ?>
                        <tr>
                            <td><span class="pb-global-label"><?= Helpers::e($lbl['name']) ?></span></td>
                            <td class="fw-semibold text-dark"><?= Helpers::e($lbl['name']) ?></td>
                            <td class="tabular-nums"><?= (int) $lbl['product_count'] ?> produk</td>
                            <?php if ($isOwner): ?>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-light border btn-sm pb-edit-label-btn"
                                            data-label='<?= Helpers::e(json_encode(['id' => (int) $lbl['id'], 'name' => $lbl['name']])) ?>'>
                                        Edit
                                    </button>
                                    <form method="post" action="<?= Helpers::e(Helpers::url('/admin/menu/labels/' . (int) $lbl['id'] . '/delete')) ?>"
                                          class="d-inline" onsubmit="return confirm('Hapus label ini? Relasi label pada produk akan dilepaskan.');">
                                        <?= Csrf::field() ?>
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php if ($isOwner): ?>
<div class="modal fade" id="pbProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="post" enctype="multipart/form-data" class="modal-content border-0 pb-modal-card" id="pbProductForm"
              action="<?= Helpers::e(Helpers::url('/admin/menu/products/create')) ?>">
            <?= Csrf::field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="pmTitle">Tambah Produk</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kode Produk <span class="text-danger">*</span></label>
                        <input type="text" name="code" id="pmCode" class="form-control" maxlength="20" placeholder="STK005" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Nama Produk <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="pmName" class="form-control" maxlength="120" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
                        <select name="category_id" id="pmCategory" class="form-select" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>" data-is-beverage="<?= (int) $cat['is_beverage'] ?>">
                                    <?= Helpers::e($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Harga (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="price" id="pmPrice" class="form-control" min="100" step="100" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Ketersediaan</label>
                        <select name="availability" id="pmAvailability" class="form-select">
                            <option value="Tersedia">Tersedia</option>
                            <option value="Sold Out">Sold Out</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Deskripsi / Serving Size</label>
                        <textarea name="description" id="pmDescription" class="form-control" rows="2" placeholder="Komposisi porsi standar"></textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Protein (g)</label>
                        <input type="number" name="protein_g" id="pmProtein" class="form-control" min="0" step="0.1" placeholder="Contoh: 35">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Calories (kcal)</label>
                        <input type="number" name="calories_kcal" id="pmCalories" class="form-control" min="0" step="1" placeholder="Contoh: 520">
                    </div>
                    <div class="col-md-4" id="pmAddedSugarGroup">
                        <label class="form-label small fw-semibold">Added Sugar (g) — Khusus Minuman</label>
                        <input type="number" name="added_sugar_g" id="pmAddedSugar" class="form-control" min="0" step="0.1" value="0">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Foto Produk Lokal (JPG/PNG/WEBP, maks 2MB)</label>
                        <input type="file" name="image" id="pmImage" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        <div class="form-text" id="pmImageHint">Wajib unggah file foto lokal (URL eksternal tidak diizinkan).</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold d-block">Label Menu (Opsional)</label>
                        <div class="d-flex flex-wrap gap-3">
                            <?php foreach ($labels as $lbl): ?>
                                <label class="form-check-label small d-flex align-items-center gap-1">
                                    <input type="checkbox" name="label_ids[]" value="<?= (int) $lbl['id'] ?>" class="form-check-input pm-label-check">
                                    <span><?= Helpers::e($lbl['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn pb-btn-primary fw-semibold">Simpan Produk</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="pbCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" class="modal-content border-0 pb-modal-card" id="pbCategoryForm"
              action="<?= Helpers::e(Helpers::url('/admin/menu/categories/create')) ?>">
            <?= Csrf::field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="cmTitle">Tambah Kategori</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body d-grid gap-3">
                <div>
                    <label class="form-label small fw-semibold">Nama Kategori <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="cmName" class="form-control" maxlength="80" required>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Urutan Tampil</label>
                    <input type="number" name="sort_order" id="cmSort" class="form-control" min="0" value="8">
                </div>
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="cmIsBeverage" name="is_beverage" value="1">
                    <label class="form-check-label small" for="cmIsBeverage">
                        Kategori Minuman (tampilkan label <code>Added Sugar</code>; nonaktif untuk Makanan)
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn pb-btn-primary fw-semibold">Simpan Kategori</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="pbLabelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" class="modal-content border-0 pb-modal-card" id="pbLabelForm"
              action="<?= Helpers::e(Helpers::url('/admin/menu/labels/create')) ?>">
            <?= Csrf::field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="lmTitle">Tambah Label</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small fw-semibold">Nama Label <span class="text-danger">*</span></label>
                <input type="text" name="name" id="lmName" class="form-control" maxlength="60" required>
                <div class="form-text">Seluruh label menggunakan satu gaya tampilan global yang konsisten.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn pb-btn-primary fw-semibold">Simpan Label</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
