<?php
declare(strict_types=1);

final class OrderStateService
{
    private const ALLOWED_TRANSITIONS = [
        'Baru'       => ['Diproses', 'Dibatalkan'],
        'Diproses'   => ['Siap', 'Dibatalkan'],
        'Siap'       => ['Disajikan', 'Dibatalkan'],
        'Disajikan'  => [],
        'Dibatalkan' => [],
    ];

    private PDO $db;
    private OrderModel $orderModel;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->orderModel = new OrderModel();
    }

    public function updateOrderStatus(int $orderId, string $targetStatus): array
    {
        if (!array_key_exists($targetStatus, self::ALLOWED_TRANSITIONS)) {
            return ['ok' => false, 'status' => 422, 'message' => 'Status pesanan tidak dikenali.'];
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $orderId]);
            $order = $stmt->fetch();

            if (!$order) {
                $this->db->rollBack();
                return ['ok' => false, 'status' => 404, 'message' => 'Pesanan tidak ditemukan.'];
            }

            $currentStatus = (string) $order['order_status'];
            $paymentStatus = (string) $order['payment_status'];

            if (in_array($currentStatus, ['Disajikan', 'Dibatalkan'], true)) {
                $this->db->rollBack();
                return ['ok' => false, 'status' => 422, 'message' => "Pesanan berstatus $currentStatus sudah bersifat final dan tidak dapat diubah."];
            }

            if (!in_array($targetStatus, self::ALLOWED_TRANSITIONS[$currentStatus], true)) {
                $this->db->rollBack();
                return ['ok' => false, 'status' => 422, 'message' => "Transisi status dari $currentStatus ke $targetStatus tidak diizinkan."];
            }

            if ($targetStatus === 'Disajikan' && $paymentStatus !== 'Lunas') {
                $this->db->rollBack();
                return ['ok' => false, 'status' => 422, 'message' => 'Pesanan hanya dapat ditandai Disajikan setelah pembayaran berstatus Lunas.'];
            }

            $upd = $this->db->prepare('UPDATE orders SET order_status = :s WHERE id = :id');
            $upd->execute(['s' => $targetStatus, 'id' => $orderId]);

            $this->db->commit();
            return ['ok' => true, 'status' => 200, 'order' => $this->orderModel->findWithItems($orderId)];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('OrderStateService updateOrderStatus error: ' . $e->getMessage());
            return ['ok' => false, 'status' => 500, 'message' => 'Gagal memperbarui status pesanan.'];
        }
    }

    public function markPaid(int $orderId): array
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $orderId]);
            $order = $stmt->fetch();

            if (!$order) {
                $this->db->rollBack();
                return ['ok' => false, 'status' => 404, 'message' => 'Pesanan tidak ditemukan.'];
            }

            if ($order['payment_status'] === 'Lunas') {
                $this->db->rollBack();
                return ['ok' => false, 'status' => 422, 'message' => 'Pembayaran sudah berstatus Lunas dan terkunci.'];
            }

            if ($order['order_status'] === 'Dibatalkan') {
                $this->db->rollBack();
                return ['ok' => false, 'status' => 422, 'message' => 'Pesanan yang telah dibatalkan tidak dapat ditandai Lunas.'];
            }

            $upd = $this->db->prepare("UPDATE orders SET payment_status = 'Lunas' WHERE id = :id");
            $upd->execute(['id' => $orderId]);

            $this->db->commit();
            return ['ok' => true, 'status' => 200, 'order' => $this->orderModel->findWithItems($orderId)];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('OrderStateService markPaid error: ' . $e->getMessage());
            return ['ok' => false, 'status' => 500, 'message' => 'Gagal memperbarui status pembayaran.'];
        }
    }

    public static function getAllowedNextStatuses(string $currentStatus, string $paymentStatus): array
    {
        $next = self::ALLOWED_TRANSITIONS[$currentStatus] ?? [];
        return array_map(static function (string $target) use ($paymentStatus): array {
            $blocked = ($target === 'Disajikan' && $paymentStatus !== 'Lunas');
            return [
                'status' => $target,
                'allowed' => !$blocked,
                'reason' => $blocked ? 'Tandai Lunas terlebih dahulu' : '',
            ];
        }, $next);
    }
}
