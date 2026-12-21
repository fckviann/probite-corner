<?php
declare(strict_types=1);

final class LabelModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function all(): array
    {
        $sql = 'SELECT l.*,
                    (SELECT COUNT(*) FROM product_labels pl
                     INNER JOIN products p ON p.id = pl.product_id
                     WHERE pl.label_id = l.id AND p.deleted_at IS NULL) AS product_count
                FROM labels l
                ORDER BY l.name ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM labels WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(string $name): int
    {
        $stmt = $this->db->prepare('INSERT INTO labels (name) VALUES (:name)');
        $stmt->execute(['name' => $name]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $name): void
    {
        $stmt = $this->db->prepare('UPDATE labels SET name = :name WHERE id = :id');
        $stmt->execute(['id' => $id, 'name' => $name]);
    }

    public function deleteAndDetach(int $id): void
    {
        $this->db->beginTransaction();
        try {
            $delPivot = $this->db->prepare('DELETE FROM product_labels WHERE label_id = :id');
            $delPivot->execute(['id' => $id]);

            $delLabel = $this->db->prepare('DELETE FROM labels WHERE id = :id');
            $delLabel->execute(['id' => $id]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
