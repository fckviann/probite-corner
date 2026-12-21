<?php
declare(strict_types=1);

final class ProductModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getCatalog(?string $searchName = null, ?int $categoryId = null): array
    {
        $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug, c.is_beverage, c.sort_order
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                WHERE p.deleted_at IS NULL';
        $params = [];

        if ($categoryId !== null && $categoryId > 0) {
            $sql .= ' AND p.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }
        if ($searchName !== null && trim($searchName) !== '') {
            $sql .= ' AND p.name LIKE :search_name';
            $params['search_name'] = '%' . trim($searchName) . '%';
        }

        $sql .= ' ORDER BY c.sort_order ASC, p.name ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll();

        return $this->attachLabels($products);
    }

    public function findActive(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, c.name AS category_name, c.is_beverage
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.id = :id AND p.deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $attached = $this->attachLabels([$row]);
        return $attached[0];
    }

    public function findByIds(array $ids): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $v) => $v > 0)));
        if (empty($cleanIds)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT p.*, c.name AS category_name, c.is_beverage
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.id IN ($placeholders)"
        );
        $stmt->execute($cleanIds);
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['id']] = $row;
        }
        return $map;
    }

    public function getFeaturedForLanding(int $limit = 6): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, c.name AS category_name, c.is_beverage
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.deleted_at IS NULL
             ORDER BY FIELD(p.code, "JUI001", "SMO001", "RIC001", "BUR001", "SAL001", "STK001") DESC, c.sort_order ASC, p.name ASC
             LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $this->attachLabels($stmt->fetchAll());
    }

    public function getAvailabilityCounts(): array
    {
        $row = $this->db->query(
            "SELECT
                COUNT(*) AS total_active,
                SUM(CASE WHEN availability = 'Tersedia' THEN 1 ELSE 0 END) AS available_count,
                SUM(CASE WHEN availability = 'Sold Out' THEN 1 ELSE 0 END) AS sold_out_count
             FROM products
             WHERE deleted_at IS NULL"
        )->fetch();
        return [
            'total_active' => (int) ($row['total_active'] ?? 0),
            'available_count' => (int) ($row['available_count'] ?? 0),
            'sold_out_count' => (int) ($row['sold_out_count'] ?? 0),
        ];
    }

    public function create(array $data, array $labelIds): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO products (category_id, code, name, description, price, image_path, availability, protein_g, calories_kcal, added_sugar_g)
                 VALUES (:category_id, :code, :name, :description, :price, :image_path, :availability, :protein_g, :calories_kcal, :added_sugar_g)'
            );
            $stmt->execute([
                'category_id' => $data['category_id'],
                'code' => $data['code'],
                'name' => $data['name'],
                'description' => $data['description'],
                'price' => $data['price'],
                'image_path' => $data['image_path'],
                'availability' => $data['availability'],
                'protein_g' => $data['protein_g'],
                'calories_kcal' => $data['calories_kcal'],
                'added_sugar_g' => $data['added_sugar_g'],
            ]);
            $productId = (int) $this->db->lastInsertId();
            $this->syncLabels($productId, $labelIds);
            $this->db->commit();
            return $productId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function update(int $id, array $data, array $labelIds): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE products
                 SET category_id = :category_id,
                     code = :code,
                     name = :name,
                     description = :description,
                     price = :price,
                     image_path = :image_path,
                     availability = :availability,
                     protein_g = :protein_g,
                     calories_kcal = :calories_kcal,
                     added_sugar_g = :added_sugar_g
                 WHERE id = :id AND deleted_at IS NULL'
            );
            $stmt->execute([
                'id' => $id,
                'category_id' => $data['category_id'],
                'code' => $data['code'],
                'name' => $data['name'],
                'description' => $data['description'],
                'price' => $data['price'],
                'image_path' => $data['image_path'],
                'availability' => $data['availability'],
                'protein_g' => $data['protein_g'],
                'calories_kcal' => $data['calories_kcal'],
                'added_sugar_g' => $data['added_sugar_g'],
            ]);
            $this->syncLabels($id, $labelIds);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function updateAvailability(int $id, string $availability): bool
    {
        if (!in_array($availability, ['Tersedia', 'Sold Out'], true)) {
            return false;
        }
        $stmt = $this->db->prepare(
            'UPDATE products SET availability = :availability WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id, 'availability' => $availability]);
        return $stmt->rowCount() > 0;
    }

    public function softDelete(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE products SET deleted_at = NOW(), availability = 'Sold Out' WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    private function syncLabels(int $productId, array $labelIds): void
    {
        $del = $this->db->prepare('DELETE FROM product_labels WHERE product_id = :pid');
        $del->execute(['pid' => $productId]);

        $clean = array_values(array_unique(array_filter(array_map('intval', $labelIds), static fn (int $v) => $v > 0)));
        if (empty($clean)) {
            return;
        }
        $ins = $this->db->prepare('INSERT IGNORE INTO product_labels (product_id, label_id) VALUES (:pid, :lid)');
        foreach ($clean as $lid) {
            $ins->execute(['pid' => $productId, 'lid' => $lid]);
        }
    }

    private function attachLabels(array $products): array
    {
        if (empty($products)) {
            return [];
        }
        $ids = array_map(static fn (array $p) => (int) $p['id'], $products);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            "SELECT pl.product_id, l.id, l.name
             FROM product_labels pl
             INNER JOIN labels l ON l.id = pl.label_id
             WHERE pl.product_id IN ($placeholders)
             ORDER BY l.name ASC"
        );
        $stmt->execute($ids);

        $byProduct = [];
        foreach ($stmt->fetchAll() as $row) {
            $byProduct[(int) $row['product_id']][] = [
                'id' => (int) $row['id'],
                'name' => $row['name'],
            ];
        }

        foreach ($products as &$p) {
            $p['labels'] = $byProduct[(int) $p['id']] ?? [];
            $p['nutrition'] = Helpers::buildNutritionDisplay($p);
        }
        unset($p);
        return $products;
    }
}
