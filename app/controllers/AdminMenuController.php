<?php
declare(strict_types=1);

final class AdminMenuController
{
    public function index(array $params = []): void
    {
        $user = AuthMiddleware::handle();

        $categoryModel = new CategoryModel();
        $productModel = new ProductModel();
        $labelModel = new LabelModel();

        $activeTab = in_array($_GET['tab'] ?? '', ['products', 'categories', 'labels'], true)
            ? (string) $_GET['tab']
            : 'products';

        View::render('admin/menu', [
            'pageTitle' => 'Manajemen Menu — Admin Probite Corner',
            'activeModule' => 'menu',
            'adminUser' => $user,
            'isOwner' => $user['role'] === 'Owner',
            'activeTab' => $activeTab,
            'categories' => $categoryModel->all(),
            'products' => $productModel->getCatalog(),
            'labels' => $labelModel->all(),
            'flashSuccess' => Helpers::flash('success'),
            'flashError' => Helpers::flash('error'),
        ], 'admin');
    }

    public function createProduct(array $params = []): void
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireOwner($user);
        Csrf::requireValid(false);

        $validated = $this->validateProductRequest(true);
        if (!$validated['ok']) {
            Helpers::flash('error', $validated['message']);
            Helpers::redirect('/admin/menu?tab=products');
        }

        try {
            $productModel = new ProductModel();
            $productModel->create($validated['data'], $validated['label_ids']);
            Helpers::flash('success', 'Produk "' . $validated['data']['name'] . '" berhasil ditambahkan.');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Helpers::flash('error', 'Kode produk sudah digunakan. Gunakan kode unik lain.');
            } else {
                error_log('createProduct error: ' . $e->getMessage());
                Helpers::flash('error', 'Gagal menyimpan produk baru.');
            }
        }
        Helpers::redirect('/admin/menu?tab=products');
    }

    public function updateProduct(array $params = []): void
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireOwner($user);
        Csrf::requireValid(false);

        $id = (int) ($params['id'] ?? 0);
        $productModel = new ProductModel();
        $existing = $productModel->findActive($id);
        if (!$existing) {
            Helpers::flash('error', 'Produk tidak ditemukan.');
            Helpers::redirect('/admin/menu?tab=products');
        }

        $validated = $this->validateProductRequest(false, (string) $existing['image_path']);
        if (!$validated['ok']) {
            Helpers::flash('error', $validated['message']);
            Helpers::redirect('/admin/menu?tab=products');
        }

        try {
            $productModel->update($id, $validated['data'], $validated['label_ids']);
            Helpers::flash('success', 'Produk "' . $validated['data']['name'] . '" berhasil diperbarui.');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                Helpers::flash('error', 'Kode produk sudah digunakan oleh menu lain.');
            } else {
                error_log('updateProduct error: ' . $e->getMessage());
                Helpers::flash('error', 'Gagal memperbarui produk.');
            }
        }
        Helpers::redirect('/admin/menu?tab=products');
    }

    public function deleteProduct(array $params = []): void
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireOwner($user);
        Csrf::requireValid(false);

        $id = (int) ($params['id'] ?? 0);
        $productModel = new ProductModel();
        if ($productModel->softDelete($id)) {
            Helpers::flash('success', 'Produk berhasil dihapus dari katalog aktif (riwayat transaksi tetap terjaga).');
        } else {
            Helpers::flash('error', 'Produk tidak ditemukan atau sudah dihapus.');
        }
        Helpers::redirect('/admin/menu?tab=products');
    }

    public function createCategory(array $params = []): void
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireOwner($user);
        Csrf::requireValid(false);

        $name = trim((string) ($_POST['name'] ?? ''));
        $isBeverage = !empty($_POST['is_beverage']) ? 1 : 0;
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);

        if ($name === '' || mb_strlen($name) > 80) {
            Helpers::flash('error', 'Nama kategori wajib diisi (maksimal 80 karakter).');
            Helpers::redirect('/admin/menu?tab=categories');
        }

        try {
            (new CategoryModel())->create($name, $isBeverage, $sortOrder);
            Helpers::flash('success', 'Kategori "' . $name . '" berhasil ditambahkan.');
        } catch (PDOException $e) {
            Helpers::flash('error', $e->getCode() === '23000' ? 'Nama kategori sudah ada.' : 'Gagal menyimpan kategori.');
        }
        Helpers::redirect('/admin/menu?tab=categories');
    }

    public function updateCategory(array $params = []): void
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireOwner($user);
        Csrf::requireValid(false);

        $id = (int) ($params['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $isBeverage = !empty($_POST['is_beverage']) ? 1 : 0;
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);

        if ($id <= 0 || $name === '' || mb_strlen($name) > 80) {
            Helpers::flash('error', 'Data kategori tidak valid.');
            Helpers::redirect('/admin/menu?tab=categories');
        }

        try {
            (new CategoryModel())->update($id, $name, $isBeverage, $sortOrder);
            Helpers::flash('success', 'Kategori berhasil diperbarui.');
        } catch (PDOException $e) {
            Helpers::flash('error', $e->getCode() === '23000' ? 'Nama kategori sudah digunakan.' : 'Gagal memperbarui kategori.');
        }
        Helpers::redirect('/admin/menu?tab=categories');
    }

    public function deleteCategory(array $params = []): void
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireOwner($user);
        Csrf::requireValid(false);

        $id = (int) ($params['id'] ?? 0);
        $categoryModel = new CategoryModel();
        if (!$categoryModel->find($id)) {
            Helpers::flash('error', 'Kategori tidak ditemukan.');
            Helpers::redirect('/admin/menu?tab=categories');
        }

        $linked = $categoryModel->countAllLinkedProducts($id);
        if ($linked > 0) {
            Helpers::flash('error', "Kategori tidak dapat dihapus karena masih memiliki {$linked} produk terkait (termasuk produk yang telah dihapus secara soft-delete).");
            Helpers::redirect('/admin/menu?tab=categories');
        }

        try {
            $categoryModel->delete($id);
            Helpers::flash('success', 'Kategori berhasil dihapus.');
        } catch (Throwable $e) {
            Helpers::flash('error', 'Kategori tidak dapat dihapus karena masih direferensikan oleh produk.');
        }
        Helpers::redirect('/admin/menu?tab=categories');
    }

    public function createLabel(array $params = []): void
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireOwner($user);
        Csrf::requireValid(false);

        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 60) {
            Helpers::flash('error', 'Nama label wajib diisi (maksimal 60 karakter).');
            Helpers::redirect('/admin/menu?tab=labels');
        }

        try {
            (new LabelModel())->create($name);
            Helpers::flash('success', 'Label "' . $name . '" berhasil ditambahkan.');
        } catch (PDOException $e) {
            Helpers::flash('error', $e->getCode() === '23000' ? 'Nama label sudah ada.' : 'Gagal menyimpan label.');
        }
        Helpers::redirect('/admin/menu?tab=labels');
    }

    public function updateLabel(array $params = []): void
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireOwner($user);
        Csrf::requireValid(false);

        $id = (int) ($params['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($id <= 0 || $name === '' || mb_strlen($name) > 60) {
            Helpers::flash('error', 'Data label tidak valid.');
            Helpers::redirect('/admin/menu?tab=labels');
        }

        try {
            (new LabelModel())->update($id, $name);
            Helpers::flash('success', 'Label berhasil diperbarui.');
        } catch (PDOException $e) {
            Helpers::flash('error', $e->getCode() === '23000' ? 'Nama label sudah digunakan.' : 'Gagal memperbarui label.');
        }
        Helpers::redirect('/admin/menu?tab=labels');
    }

    public function deleteLabel(array $params = []): void
    {
        $user = AuthMiddleware::handle();
        RoleMiddleware::requireOwner($user);
        Csrf::requireValid(false);

        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            Helpers::flash('error', 'Label tidak valid.');
            Helpers::redirect('/admin/menu?tab=labels');
        }

        try {
            (new LabelModel())->deleteAndDetach($id);
            Helpers::flash('success', 'Label dihapus dan dilepaskan dari seluruh produk terkait.');
        } catch (Throwable $e) {
            Helpers::flash('error', 'Gagal menghapus label.');
        }
        Helpers::redirect('/admin/menu?tab=labels');
    }

    private function validateProductRequest(bool $isCreate, ?string $existingImagePath = null): array
    {
        if (!empty($_POST['image_path']) && Validator::isExternalUrl((string) $_POST['image_path'])) {
            return ['ok' => false, 'message' => 'URL gambar eksternal tidak diizinkan. Unggah file gambar lokal.'];
        }

        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $category = (new CategoryModel())->find($categoryId);
        if (!$category) {
            return ['ok' => false, 'message' => 'Pilih kategori yang valid.'];
        }

        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        if (!preg_match('/^[A-Z0-9\-_]{2,20}$/', $code)) {
            return ['ok' => false, 'message' => 'Kode produk wajib 2–20 karakter alfanumerik (contoh: STK005).'];
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120) {
            return ['ok' => false, 'message' => 'Nama produk wajib diisi (maksimal 120 karakter).'];
        }

        $description = trim((string) ($_POST['description'] ?? ''));
        $price = (int) ($_POST['price'] ?? -1);
        if ($price <= 0) {
            return ['ok' => false, 'message' => 'Harga produk harus lebih dari Rp 0.'];
        }

        $availability = trim((string) ($_POST['availability'] ?? 'Tersedia'));
        if (!in_array($availability, ['Tersedia', 'Sold Out'], true)) {
            $availability = 'Tersedia';
        }

        $proteinRaw = trim((string) ($_POST['protein_g'] ?? ''));
        $proteinG = null;
        if ($proteinRaw !== '') {
            if (!is_numeric($proteinRaw) || (float) $proteinRaw < 0) {
                return ['ok' => false, 'message' => 'Nilai protein harus angka >= 0.'];
            }
            $proteinG = round((float) $proteinRaw, 2);
        }

        $caloriesRaw = trim((string) ($_POST['calories_kcal'] ?? ''));
        $caloriesKcal = null;
        if ($caloriesRaw !== '') {
            if (!ctype_digit($caloriesRaw)) {
                return ['ok' => false, 'message' => 'Nilai kalori harus bilangan bulat >= 0.'];
            }
            $caloriesKcal = (int) $caloriesRaw;
        }

        $isBeverage = (int) $category['is_beverage'] === 1;
        $addedSugarG = null;
        if ($isBeverage) {
            $sugarRaw = trim((string) ($_POST['added_sugar_g'] ?? ''));
            if ($sugarRaw === '') {
                $addedSugarG = 0.00;
            } elseif (!is_numeric($sugarRaw) || (float) $sugarRaw < 0) {
                return ['ok' => false, 'message' => 'Nilai Added Sugar harus angka >= 0.'];
            } else {
                $addedSugarG = round((float) $sugarRaw, 2);
            }
        }

        $imagePath = $existingImagePath;
        $hasFile = isset($_FILES['image']) && is_array($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if ($hasFile) {
            $uploadRes = (new UploadService())->handleProductImage($_FILES['image']);
            if (!$uploadRes['ok']) {
                return ['ok' => false, 'message' => $uploadRes['message']];
            }
            $imagePath = $uploadRes['relative_path'];
        } elseif ($isCreate || empty($imagePath)) {
            return ['ok' => false, 'message' => 'Foto produk lokal wajib diunggah (JPG/PNG/WEBP).'];
        }

        if (Validator::isExternalUrl((string) $imagePath)) {
            return ['ok' => false, 'message' => 'Path gambar eksternal tidak diizinkan.'];
        }

        $labelIds = isset($_POST['label_ids']) && is_array($_POST['label_ids']) ? $_POST['label_ids'] : [];

        return [
            'ok' => true,
            'data' => [
                'category_id' => $categoryId,
                'code' => $code,
                'name' => $name,
                'description' => $description !== '' ? $description : null,
                'price' => $price,
                'image_path' => $imagePath,
                'availability' => $availability,
                'protein_g' => $proteinG,
                'calories_kcal' => $caloriesKcal,
                'added_sugar_g' => $addedSugarG,
            ],
            'label_ids' => $labelIds,
        ];
    }
}
