<?php
declare(strict_types=1);

final class OrderModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findWithItems(int $orderId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $orderId]);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }
        $order['items'] = $this->getItems($orderId);
        return $order;
    }

    public function findByCodeWithItems(string $orderCode): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE order_code = :code LIMIT 1');
        $stmt->execute(['code' => $orderCode]);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }
        $order['items'] = $this->getItems((int) $order['id']);
        return $order;
    }

    public function findByIdempotencyKey(string $key): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE idempotency_key = :k LIMIT 1');
        $stmt->execute(['k' => $key]);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }
        $order['items'] = $this->getItems((int) $order['id']);
        return $order;
    }

    public function findTodayForCustomerByQueue(string $queueNumber): ?array
    {
        $normalized = str_pad(ltrim(preg_replace('/\D/', '', $queueNumber) ?? '', '0') ?: '0', 3, '0', STR_PAD_LEFT);
        if ($normalized === '000') {
            return null;
        }
        $today = Helpers::todayJakarta();
        $stmt = $this->db->prepare(
            "SELECT * FROM orders
             WHERE order_date = :d
               AND queue_number = :q
               AND order_status <> 'Dibatalkan'
             LIMIT 1"
        );
        $stmt->execute(['d' => $today, 'q' => $normalized]);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }
        $order['items'] = $this->getItems((int) $order['id']);
        return $order;
    }

    public function getTodayQueueSummary(): array
    {
        $today = Helpers::todayJakarta();

        $lastIssuedStmt = $this->db->prepare(
            'SELECT queue_number FROM orders WHERE order_date = :d ORDER BY CAST(queue_number AS UNSIGNED) DESC LIMIT 1'
        );
        $lastIssuedStmt->execute(['d' => $today]);
        $lastIssued = $lastIssuedStmt->fetchColumn();

        $lastReadyStmt = $this->db->prepare(
            "SELECT queue_number FROM orders WHERE order_date = :d AND order_status = 'Siap' ORDER BY CAST(queue_number AS UNSIGNED) DESC LIMIT 1"
        );
        $lastReadyStmt->execute(['d' => $today]);
        $lastReady = $lastReadyStmt->fetchColumn();

        $activeStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM orders WHERE order_date = :d AND order_status IN ('Baru', 'Diproses', 'Siap')"
        );
        $activeStmt->execute(['d' => $today]);
        $activeCount = (int) $activeStmt->fetchColumn();

        return [
            'date' => $today,
            'last_ready_queue' => $lastReady ? (string) $lastReady : '-',
            'last_issued_queue' => $lastIssued ? (string) $lastIssued : '-',
            'active_queue_count' => $activeCount,
        ];
    }

    public function listAdminOrders(string $date, ?string $status = null, ?string $search = null, string $sortDir = 'DESC'): array
    {
        $sql = 'SELECT o.*,
                    (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS total_items
                FROM orders o
                WHERE o.order_date = :d';
        $params = ['d' => $date];

        $validStatuses = ['Baru', 'Diproses', 'Siap', 'Disajikan', 'Dibatalkan'];
        if ($status !== null && in_array($status, $validStatuses, true)) {
            $sql .= ' AND o.order_status = :status';
            $params['status'] = $status;
        }

        if ($search !== null && trim($search) !== '') {
            $q = trim($search);
            $sql .= ' AND (o.queue_number LIKE :s1 OR o.order_code LIKE :s2)';
            $params['s1'] = '%' . $q . '%';
            $params['s2'] = '%' . $q . '%';
        }

        $dir = strtoupper($sortDir) === 'ASC' ? 'ASC' : 'DESC';
        $sql .= " ORDER BY CAST(o.queue_number AS UNSIGNED) $dir, o.id $dir";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getRecentToday(int $limit = 10): array
    {
        $today = Helpers::todayJakarta();
        $stmt = $this->db->prepare(
            'SELECT o.*,
                (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS total_items
             FROM orders o
             WHERE o.order_date = :d
             ORDER BY o.id DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':d', $today);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getItems(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, product_id, product_code_snapshot, product_name_snapshot, unit_price_snapshot, quantity, note, line_subtotal
             FROM order_items
             WHERE order_id = :oid
             ORDER BY id ASC'
        );
        $stmt->execute(['oid' => $orderId]);
        return $stmt->fetchAll();
    }
}
