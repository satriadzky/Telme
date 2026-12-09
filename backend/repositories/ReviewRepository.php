<?php

declare(strict_types=1);

namespace TelMe\Repositories;

use PDO;
use TelMe\Config\Database;

final class ReviewRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function existsForOrder(int $pesananId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM ulasan WHERE pesanan_id = ? LIMIT 1');
        $stmt->execute([$pesananId]);
        return $stmt->fetchColumn() !== false;
    }

    public function create(int $pesananId, int $userId, int $rating, ?string $komentar): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO ulasan (pesanan_id, user_id, nilai_rating, komentar) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$pesananId, $userId, $rating, $komentar]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByMerchant(int $penjualId): array
    {
        $stmt = $this->db->prepare(
            'SELECT u.ulasan_id, u.pesanan_id, u.user_id, u.nilai_rating, u.komentar, u.tanggal_ulasan,
                    p.nama AS nama_pengguna, p.foto_profil
             FROM ulasan u
             INNER JOIN pesanan o ON o.pesanan_id = u.pesanan_id
             INNER JOIN pengguna p ON p.user_id = u.user_id
             WHERE o.penjual_id = ?
             ORDER BY u.tanggal_ulasan DESC, u.ulasan_id DESC'
        );
        $stmt->execute([$penjualId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT u.*, o.penjual_id, pj.nama_toko
             FROM ulasan u
             INNER JOIN pesanan o ON o.pesanan_id = u.pesanan_id
             INNER JOIN penjual pj ON pj.penjual_id = o.penjual_id
             WHERE u.user_id = ?
             ORDER BY u.tanggal_ulasan DESC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
}
