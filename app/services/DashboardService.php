<?php
declare(strict_types=1);

final class DashboardService
{
    private PDO $db;
    private ProductModel $productModel;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->productModel = new ProductModel();
    }

    public function getTodayMetrics(string $role): array
    {
        $today = Helpers::todayJakarta();

        $lastQStmt = $this->db->prepare(
            'SELECT queue_number FROM orders WHERE order_date = :d ORDER BY CAST(queue_number AS UNSIGNED) DESC LIMIT 1'
        );
        $lastQStmt->execute(['d' => $today]);
        $currentOrderNum = $lastQStmt->fetchColumn();

        $countsStmt = $this->db->prepare(
            "SELECT
                SUM(CASE WHEN order_status NOT IN ('Disajikan', 'Dibatalkan') THEN 1 ELSE 0 END) AS active_orders,
                SUM(CASE WHEN order_status = 'Disajikan' THEN 1 ELSE 0 END) AS completed_transactions
             FROM orders
             WHERE order_date = :d"
        );
        $countsStmt->execute(['d' => $today]);
        $counts = $countsStmt->fetch() ?: [];

        $avail = $this->productModel->getAvailabilityCounts();

        $metrics = [
            'date' => $today,
            'current_order_number' => $currentOrderNum ? (string) $currentOrderNum : '-',
            'active_orders' => (int) ($counts['active_orders'] ?? 0),
            'completed_transactions' => (int) ($counts['completed_transactions'] ?? 0),
            'available_menus' => $avail['available_count'],
            'total_active_menus' => $avail['total_active'],
        ];

        if ($role === 'Owner') {
            $revStmt = $this->db->prepare(
                "SELECT COALESCE(SUM(total), 0) AS revenue
                 FROM orders
                 WHERE order_date = :d AND order_status = 'Disajikan'"
            );
            $revStmt->execute(['d' => $today]);
            $revenue = (int) $revStmt->fetchColumn();
            $txCount = $metrics['completed_transactions'];

            $metrics['revenue'] = $revenue;
            $metrics['avg_transaction'] = $txCount > 0 ? (int) round($revenue / $txCount) : 0;
        }

        return $metrics;
    }
}
