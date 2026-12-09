<?php

declare(strict_types=1);

namespace TelMe\Repositories;

use PDO;
use TelMe\Config\Database;

final class CourierRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByUserId(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT k.kurir_id, k.user_id, k.status_kurir, p.nama, p.no_telepon
             FROM kurir k
             INNER JOIN pengguna p ON p.user_id = k.user_id
             WHERE k.user_id = ? LIMIT 1'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $kurirId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT k.kurir_id, k.user_id, k.status_kurir, p.nama, p.no_telepon
             FROM kurir k
             INNER JOIN pengguna p ON p.user_id = k.user_id
             WHERE k.kurir_id = ? LIMIT 1'
        );
        $stmt->execute([$kurirId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function createForUser(int $userId, string $status = 'tersedia'): int
    {
        $stmt = $this->db->prepare('INSERT INTO kurir (user_id, status_kurir) VALUES (?, ?)');
        $stmt->execute([$userId, $status]);
        return (int)$this->db->lastInsertId();
    }

    public function updateStatus(int $kurirId, string $status): void
    {
        $stmt = $this->db->prepare('UPDATE kurir SET status_kurir = ? WHERE kurir_id = ?');
        $stmt->execute([$status, $kurirId]);
    }
}
