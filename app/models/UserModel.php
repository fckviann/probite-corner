<?php
declare(strict_types=1);

final class UserModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getActiveProfiles(): array
    {
        $stmt = $this->db->query(
            'SELECT id, display_name, role, avatar_path FROM users WHERE is_active = 1 ORDER BY FIELD(role, "Owner", "Staff"), id ASC'
        );
        return $stmt->fetchAll();
    }

    public function findActiveById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, display_name, role, avatar_path, is_active FROM users WHERE id = :id AND is_active = 1 LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findActiveWithPinById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, display_name, role, pin_hash, avatar_path FROM users WHERE id = :id AND is_active = 1 LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
