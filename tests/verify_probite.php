<?php
declare(strict_types=1);

/**
 * Probite Corner — Automated Backend & Business Rules Verification Script
 * Jalankan di terminal XAMPP: php tests/verify_probite.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

$passed = 0;
$failed = 0;

function check(string $label, bool $condition, string $detail = ''): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}" . ($detail !== '' ? " -> {$detail}" : '') . "\n";
    }
}

echo "=== Probite Corner QA Verification Suite ===\n\n";

$db = Database::getConnection();
$catModel = new CategoryModel();
$prodModel = new ProductModel();
$orderModel = new OrderModel();
$userModel = new UserModel();

// 1. Seed categories & products
$cats = $catModel->all();
$expectedCats = ['Steak', 'Salad', 'Burrito', 'Rice Bowl', 'Juice', 'Smoothies', 'Refresher'];
check('Seed tepat 7 kategori berurutan', array_column($cats, 'name') === $expectedCats);

$prods = $prodModel->getCatalog();
check('Seed tepat 28 produk aktif', count($prods) === 28, 'count=' . count($prods));

$allAvail = true;
$foodSugarOk = true;
$bevSugarOk = true;
foreach ($prods as $p) {
    if ($p['availability'] !== 'Tersedia') {
        $allAvail = false;
    }
    $nutTypes = array_column($p['nutrition'], 'type');
    if ((int) $p['is_beverage'] === 0) {
        if ($p['added_sugar_g'] !== null || in_array('added_sugar', $nutTypes, true)) {
            $foodSugarOk = false;
        }
    } else {
        $sugarTexts = array_column(array_filter($p['nutrition'], static fn ($n) => $n['type'] === 'added_sugar'), 'text');
        if ($p['added_sugar_g'] === null || $sugarTexts !== ['0 g Added Sugar']) {
            $bevSugarOk = false;
        }
    }
}
check('Semua 28 produk seed berstatus Tersedia', $allAvail);
check('Nutrisi makanan hanya Protein + Calories (added_sugar_g NULL)', $foodSugarOk);
check('Nutrisi minuman menampilkan 0 g Added Sugar (bukan 0 g Total Sugar)', $bevSugarOk);

// 2. Auth bcrypt verification
$owner = $userModel->findActiveWithPinById(1);
$staff = $userModel->findActiveWithPinById(2);
check('Akun Owner demo terverifikasi password_verify(123456)', $owner !== null && password_verify('123456', $owner['pin_hash']));
check('Akun Owner menolak PIN salah', $owner !== null && !password_verify('000000', $owner['pin_hash']));
check('Akun Staff demo terverifikasi password_verify(654321)', $staff !== null && password_verify('654321', $staff['pin_hash']));

// 3. WhatsApp & external URL validation
check('Validator WA menerima 08xxxxxxxxxx', Validator::isValidWhatsapp(Validator::normalizeWhatsapp('081234567890')));
check('Validator WA menerima 628xxxxxxxxxx', Validator::isValidWhatsapp(Validator::normalizeWhatsapp('6281234567890')));
check('Validator WA menerima kosong (opsional)', Validator::isValidWhatsapp(Validator::normalizeWhatsapp('')));
check('Validator WA menolak format invalid', !Validator::isValidWhatsapp(Validator::normalizeWhatsapp('021555123')));
check('Validator menolak external URL gambar', Validator::isExternalUrl('https://example.com/a.jpg'));

// 4. Dashboard RBAC financial isolation
$dash = new DashboardService();
$ownerMetrics = $dash->getTodayMetrics('Owner');
$staffMetrics = $dash->getTodayMetrics('Staff');
check('Dashboard Owner memuat Omzet & Rata-rata', array_key_exists('revenue', $ownerMetrics) && array_key_exists('avg_transaction', $ownerMetrics));
check('Dashboard Staff TIDAK menerima Omzet / Rata-rata', !array_key_exists('revenue', $staffMetrics) && !array_key_exists('avg_transaction', $staffMetrics));

// 5. Checkout transaction, 10% tax, idempotency, state machine, payment lock, and rollback cleanup
$statusNow = Helpers::getRestaurantStatus();
if ($statusNow['is_open']) {
    $checkout = new CheckoutService();
    $state = new OrderStateService();
    $idemKey = 'qa-test-' . bin2hex(random_bytes(10));

    $res1 = $checkout->placeOrder([
        'idempotency_key' => $idemKey,
        'customer_name' => 'QA Tester',
        'whatsapp' => '081234567890',
        'payment_method' => 'Bayar di Kasir',
        'items' => [
            ['product_id' => 1, 'quantity' => 2, 'note' => 'Saus pisah'],
            ['product_id' => 17, 'quantity' => 1, 'note' => 'Tanpa es'],
        ],
    ]);

    check('Checkout berhasil membuat order', !empty($res1['ok']) && !empty($res1['order']));

    if (!empty($res1['ok'])) {
        $ord = $res1['order'];
        $expectedSub = 39000 * 2 + 18000;
        $expectedTax = (int) round($expectedSub * 0.10);
        $expectedTot = $expectedSub + $expectedTax;
        check('Perhitungan server Subtotal + Pajak 10% + Total akurat',
            (int) $ord['subtotal'] === $expectedSub && (int) $ord['tax_amount'] === $expectedTax && (int) $ord['total'] === $expectedTot
        );

        // Idempotency replay
        $resReplay = $checkout->placeOrder([
            'idempotency_key' => $idemKey,
            'customer_name' => 'QA Tester',
            'whatsapp' => '081234567890',
            'payment_method' => 'Bayar di Kasir',
            'items' => [['product_id' => 1, 'quantity' => 2, 'note' => 'Saus pisah']],
        ]);
        check('Idempotency key sama mengembalikan order & antrean yang sama',
            !empty($resReplay['ok']) && (int) $resReplay['order']['id'] === (int) $ord['id'] && $resReplay['order']['queue_number'] === $ord['queue_number']
        );

        // Customer queue lookup
        $found = $orderModel->findTodayForCustomerByQueue($ord['queue_number']);
        check('Tracking customer menemukan order dengan nomor antrean saja', $found !== null && (int) $found['id'] === (int) $ord['id']);

        // State transitions & unpaid guard
        $oid = (int) $ord['id'];
        check('Transisi Baru -> Diproses berhasil', $state->updateOrderStatus($oid, 'Diproses')['ok'] === true);
        check('Transisi Diproses -> Siap berhasil', $state->updateOrderStatus($oid, 'Siap')['ok'] === true);
        check('Guard: Siap -> Disajikan DITOLAK saat Belum Dibayar', $state->updateOrderStatus($oid, 'Disajikan')['ok'] === false);
        check('Tandai Lunas berhasil', $state->markPaid($oid)['ok'] === true);
        check('Guard: Lunas terkunci (tidak bisa ditandai ulang)', $state->markPaid($oid)['ok'] === false);
        check('Transisi Siap -> Disajikan berhasil setelah Lunas', $state->updateOrderStatus($oid, 'Disajikan')['ok'] === true);
        check('Guard: Disajikan bersifat final (tidak bisa dibatalkan)', $state->updateOrderStatus($oid, 'Dibatalkan')['ok'] === false);

        // Clean up QA test record
        $db->prepare('DELETE FROM order_items WHERE order_id = :id')->execute(['id' => $oid]);
        $db->prepare('DELETE FROM orders WHERE id = :id')->execute(['id' => $oid]);
    }
} else {
    echo "[SKIP] Uji checkout live dilewati karena jam operasional saat ini sedang tutup ({$statusNow['detail']}).\n";
}

echo "\nRingkasan: {$passed} PASS, {$failed} FAIL\n";
exit($failed > 0 ? 1 : 0);
