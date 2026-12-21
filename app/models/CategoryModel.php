<?php
declare(strict_types=1);

final class CategoryModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function all(): array
    {
        $sql = 'SELECT c.*,
                    (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.deleted_at IS NULL) AS active_product_count,
                    (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS total_linked_product_count
                FROM categories c
                ORDER BY c.sort_order ASC, c.name ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(string $name, int $isBeverage, int $sortOrder): int
    {
        $slug = Helpers::slugify($name);
        $stmt = $this->db->prepare(
            'INSERT INTO categories (name, slug, is_beverage, sort_order) VALUES (:name, :slug, :is_beverage, :sort_order)'
        );
        $stmt->execute([
            'name' => $name,
            'slug' => $slug,
            'is_beverage' => $isBeverage ? 1 : 0,
            'sort_order' => max(0, $sortOrder),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $name, int $isBeverage, int $sortOrder): void
    {
        $slug = Helpers::slugify($name);
        $stmt = $this->db->prepare(
            'UPDATE categories SET name = :name, slug = :slug, is_beverage = :is_beverage, sort_order = :sort_order WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'name' => $name,
            'slug' => $slug,
            'is_beverage' => $isBeverage ? 1 : 0,
            'sort_order' => max(0, $sortOrder),
        ]);
    }

    public function countAllLinkedProducts(int $categoryId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM products WHERE category_id = :cid');
        $stmt->execute(['cid' => $categoryId]);
        return (int) $stmt->fetchColumn();
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
