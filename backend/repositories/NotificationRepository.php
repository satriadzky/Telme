<?php

declare(strict_types=1);

namespace TelMe\Repositories;

use PDO;
use TelMe\Config\Database;

final class NotificationRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function create(int $userId, ?int $pesananId, string $judul, string $pesan): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO notifikasi (user_id, pesanan_id, judul, pesan) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $pesananId, $judul, $pesan]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM notifikasi WHERE user_id = ? ORDER BY waktu DESC, notifikasi_id DESC LIMIT 100'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function countUnread(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM notifikasi WHERE user_id = ? AND status_baca = 0');
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }

    public function markRead(int $notifikasiId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE notifikasi SET status_baca = 1 WHERE notifikasi_id = ? AND user_id = ?'
        );
        $stmt->execute([$notifikasiId, $userId]);
        return $stmt->rowCount() > 0;
    }

    public function markAllRead(int $userId): void
    {
        $stmt = $this->db->prepare('UPDATE notifikasi SET status_baca = 1 WHERE user_id = ? AND status_baca = 0');
        $stmt->execute([$userId]);
    }
}
