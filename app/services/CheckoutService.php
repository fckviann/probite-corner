<?php
declare(strict_types=1);

final class CheckoutService
{
    private PDO $db;
    private OrderModel $orderModel;
    private ProductModel $productModel;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->orderModel = new OrderModel();
        $this->productModel = new ProductModel();
    }

    public function placeOrder(array $payload): array
    {
        $idempotencyKey = trim((string) ($payload['idempotency_key'] ?? ''));
        if (!preg_match('/^[a-zA-Z0-9\-_]{16,64}$/', $idempotencyKey)) {
            return ['ok' => false, 'status' => 422, 'message' => 'Token transaksi tidak valid. Muat ulang halaman lalu coba kembali.'];
        }

        $existing = $this->orderModel->findByIdempotencyKey($idempotencyKey);
        if ($existing !== null) {
            return ['ok' => true, 'status' => 200, 'idempotent_replay' => true, 'order' => $existing];
        }

        $restaurantStatus = Helpers::getRestaurantStatus();
        if (!$restaurantStatus['is_open']) {
            return ['ok' => false, 'status' => 400, 'message' => 'Restoran Sedang Tutup. Pemesanan tidak dapat diproses saat ini.'];
        }

        $customerName = trim((string) ($payload['customer_name'] ?? ''));
        if ($customerName === '' || mb_strlen($customerName) > 100) {
            return ['ok' => false, 'status' => 422, 'message' => 'Nama pelanggan wajib diisi (maksimal 100 karakter).'];
        }

        $whatsappRaw = isset($payload['whatsapp']) ? (string) $payload['whatsapp'] : null;
        $whatsapp = Validator::normalizeWhatsapp($whatsappRaw);
        if (!Validator::isValidWhatsapp($whatsapp)) {
            return ['ok' => false, 'status' => 422, 'message' => 'Format nomor WhatsApp tidak valid. Gunakan awalan 08 atau 628.'];
        }

        $paymentMethod = trim((string) ($payload['payment_method'] ?? ''));
        if (!in_array($paymentMethod, ['Bayar di Kasir', 'Bayar di Tempat'], true)) {
            return ['ok' => false, 'status' => 422, 'message' => 'Metode pembayaran harus Bayar di Kasir atau Bayar di Tempat.'];
        }

        $rawItems = $payload['items'] ?? null;
        if (!is_array($rawItems) || empty($rawItems)) {
            return ['ok' => false, 'status' => 422, 'message' => 'Keranjang belanja tidak boleh kosong.'];
        }

        $groupedItems = [];
        foreach ($rawItems as $item) {
            if (!is_array($item)) {
                continue;
            }
            $pid = (int) ($item['product_id'] ?? 0);
            $qty = (int) ($item['quantity'] ?? 0);
            $note = trim((string) ($item['note'] ?? ''));
            if (mb_strlen($note) > 255) {
                $note = mb_substr($note, 0, 255);
            }
            if ($pid <= 0 || $qty <= 0) {
                return ['ok' => false, 'status' => 422, 'message' => 'Item atau jumlah pesanan tidak valid.'];
            }
            if (!isset($groupedItems[$pid])) {
                $groupedItems[$pid] = ['product_id' => $pid, 'quantity' => $qty, 'note' => $note];
            } else {
                $groupedItems[$pid]['quantity'] += $qty;
                if ($note !== '' && $groupedItems[$pid]['note'] === '') {
                    $groupedItems[$pid]['note'] = $note;
                }
            }
        }

        if (empty($groupedItems)) {
            return ['ok' => false, 'status' => 422, 'message' => 'Keranjang belanja tidak boleh kosong.'];
        }

        $today = Helpers::todayJakarta();
        $taxRate = (float) Helpers::appConfig('tax_rate', 0.10);

        $this->db->beginTransaction();
        try {
            $dupStmt = $this->db->prepare('SELECT id FROM orders WHERE idempotency_key = :k LIMIT 1 FOR UPDATE');
            $dupStmt->execute(['k' => $idempotencyKey]);
            $dupId = $dupStmt->fetchColumn();
            if ($dupId) {
                $this->db->commit();
                return [
                    'ok' => true,
                    'status' => 200,
                    'idempotent_replay' => true,
                    'order' => $this->orderModel->findWithItems((int) $dupId),
                ];
            }

            $dbProducts = $this->productModel->findByIds(array_keys($groupedItems));
            $unavailable = [];
            $orderItemSnapshots = [];
            $subtotal = 0;

            foreach ($groupedItems as $pid => $reqItem) {
                if (!isset($dbProducts[$pid]) || $dbProducts[$pid]['deleted_at'] !== null) {
                    $unavailable[] = ['product_id' => $pid, 'reason' => 'deleted', 'name' => 'Produk #' . $pid];
                    continue;
                }
                $prod = $dbProducts[$pid];
                if ($prod['availability'] !== 'Tersedia') {
                    $unavailable[] = ['product_id' => $pid, 'reason' => 'sold_out', 'name' => $prod['name']];
                    continue;
                }

                $unitPrice = (int) $prod['price'];
                $qty = (int) $reqItem['quantity'];
                $lineSubtotal = $unitPrice * $qty;
                $subtotal += $lineSubtotal;

                $orderItemSnapshots[] = [
                    'product_id' => $pid,
                    'product_code_snapshot' => (string) $prod['code'],
                    'product_name_snapshot' => (string) $prod['name'],
                    'unit_price_snapshot' => $unitPrice,
                    'quantity' => $qty,
                    'note' => $reqItem['note'] !== '' ? $reqItem['note'] : null,
                    'line_subtotal' => $lineSubtotal,
                ];
            }

            if (!empty($unavailable)) {
                $this->db->rollBack();
                $names = implode(', ', array_map(static fn (array $u) => $u['name'], $unavailable));
                return [
                    'ok' => false,
                    'status' => 409,
                    'code' => 'ITEMS_UNAVAILABLE',
                    'unavailable_items' => $unavailable,
                    'message' => 'Sebagian menu tidak tersedia / Sold Out (' . $names . '). Hapus item tersebut dari keranjang sebelum melanjutkan.',
                ];
            }

            $taxAmount = (int) round($subtotal * $taxRate);
            $total = $subtotal + $taxAmount;

            $initSeq = $this->db->prepare(
                'INSERT IGNORE INTO daily_queue_sequences (queue_date, last_number, updated_at) VALUES (:d, 0, NOW())'
            );
            $initSeq->execute(['d' => $today]);

            $lockSeq = $this->db->prepare(
                'SELECT last_number FROM daily_queue_sequences WHERE queue_date = :d FOR UPDATE'
            );
            $lockSeq->execute(['d' => $today]);
            $lastNum = (int) $lockSeq->fetchColumn();
            $nextNum = $lastNum + 1;

            $updSeq = $this->db->prepare(
                'UPDATE daily_queue_sequences SET last_number = :n, updated_at = NOW() WHERE queue_date = :d'
            );
            $updSeq->execute(['n' => $nextNum, 'd' => $today]);

            $queueNumber = str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
            $orderCode = str_replace('-', '', $today) . '-' . $queueNumber;

            $insOrder = $this->db->prepare(
                "INSERT INTO orders (
                    order_code, order_date, queue_number, idempotency_key,
                    customer_name, whatsapp, subtotal, tax_rate, tax_amount, total,
                    payment_method, payment_status, order_status
                 ) VALUES (
                    :order_code, :order_date, :queue_number, :idempotency_key,
                    :customer_name, :whatsapp, :subtotal, :tax_rate, :tax_amount, :total,
                    :payment_method, 'Belum Dibayar', 'Baru'
                 )"
            );
            $insOrder->execute([
                'order_code' => $orderCode,
                'order_date' => $today,
                'queue_number' => $queueNumber,
                'idempotency_key' => $idempotencyKey,
                'customer_name' => $customerName,
                'whatsapp' => $whatsapp,
                'subtotal' => $subtotal,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'payment_method' => $paymentMethod,
            ]);

            $orderId = (int) $this->db->lastInsertId();

            $insItem = $this->db->prepare(
                'INSERT INTO order_items (
                    order_id, product_id, product_code_snapshot, product_name_snapshot,
                    unit_price_snapshot, quantity, note, line_subtotal
                 ) VALUES (
                    :order_id, :product_id, :code, :name, :unit_price, :qty, :note, :line_subtotal
                 )'
            );

            foreach ($orderItemSnapshots as $snap) {
                $insItem->execute([
                    'order_id' => $orderId,
                    'product_id' => $snap['product_id'],
                    'code' => $snap['product_code_snapshot'],
                    'name' => $snap['product_name_snapshot'],
                    'unit_price' => $snap['unit_price_snapshot'],
                    'qty' => $snap['quantity'],
                    'note' => $snap['note'],
                    'line_subtotal' => $snap['line_subtotal'],
                ]);
            }

            $this->db->commit();

            return [
                'ok' => true,
                'status' => 201,
                'idempotent_replay' => false,
                'order' => $this->orderModel->findWithItems($orderId),
            ];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($e->getCode() === '23000') {
                $replayed = $this->orderModel->findByIdempotencyKey($idempotencyKey);
                if ($replayed !== null) {
                    return ['ok' => true, 'status' => 200, 'idempotent_replay' => true, 'order' => $replayed];
                }
            }
            error_log('CheckoutService PDOException: ' . $e->getMessage());
            return ['ok' => false, 'status' => 500, 'message' => 'Terjadi kendala saat memproses pesanan. Silakan coba beberapa saat lagi.'];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('CheckoutService Error: ' . $e->getMessage());
            return ['ok' => false, 'status' => 500, 'message' => 'Terjadi kendala sistem saat memproses pesanan.'];
        }
    }
}
