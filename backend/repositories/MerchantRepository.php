<?php

declare(strict_types=1);

namespace TelMe\Repositories;

use PDO;
use TelMe\Config\Database;

final class MerchantRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $penjualId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*,
                    COALESCE(AVG(u.nilai_rating), 0) AS rating_rata_rata,
                    COUNT(u.ulasan_id) AS jumlah_ulasan
             FROM penjual p
             LEFT JOIN pesanan o ON o.penjual_id = p.penjual_id
             LEFT JOIN ulasan u ON u.pesanan_id = o.pesanan_id
             WHERE p.penjual_id = ?
             GROUP BY p.penjual_id
             LIMIT 1'
        );
        $stmt->execute([$penjualId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByUserId(int $userId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM penjual WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listOpen(?string $search = null): array
    {
        $sql = 'SELECT p.*,
                       COALESCE(AVG(u.nilai_rating), 0) AS rating_rata_rata,
                       COUNT(DISTINCT u.ulasan_id) AS jumlah_ulasan
                FROM penjual p
                LEFT JOIN pesanan o ON o.penjual_id = p.penjual_id
                LEFT JOIN ulasan u ON u.pesanan_id = o.pesanan_id
                WHERE p.status_toko <> \'nonaktif\'';
        $params = [];

        if ($search !== null && $search !== '') {
            $sql .= ' AND (p.nama_toko LIKE ? OR p.alamat_toko LIKE ? OR EXISTS (
                SELECT 1 FROM menu m
                WHERE m.penjual_id = p.penjual_id AND m.deleted_at IS NULL AND m.aktif = 1
                  AND (m.nama_menu LIKE ? OR m.deskripsi LIKE ?)
            ))';
            $like = '%' . $search . '%';
            $params = [$like, $like, $like, $like];
        }

        $sql .= ' GROUP BY p.penjual_id ORDER BY p.penjual_id ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function create(
        int $userId,
        string $namaToko,
        string $alamatToko,
        string $kontak,
        float $latitude,
        float $longitude,
        string $statusToko = 'buka'
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO penjual (user_id, nama_toko, alamat_toko, kontak, latitude, longitude, status_toko)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $namaToko, $alamatToko, $kontak, $latitude, $longitude, $statusToko]);
        return (int)$this->db->lastInsertId();
    }

    public function update(
        int $penjualId,
        string $namaToko,
        string $alamatToko,
        string $kontak,
        float $latitude,
        float $longitude,
        string $statusToko
    ): void {
        $stmt = $this->db->prepare(
            'UPDATE penjual
             SET nama_toko = ?, alamat_toko = ?, kontak = ?, latitude = ?, longitude = ?, status_toko = ?
             WHERE penjual_id = ?'
        );
        $stmt->execute([$namaToko, $alamatToko, $kontak, $latitude, $longitude, $statusToko, $penjualId]);
    }

    public function updatePhoto(int $penjualId, string $photoPath): void
    {
        $stmt = $this->db->prepare('UPDATE penjual SET foto_toko = ? WHERE penjual_id = ?');
        $stmt->execute([$photoPath, $penjualId]);
    }

    public function updateStatus(int $penjualId, string $statusToko): void
    {
        $stmt = $this->db->prepare('UPDATE penjual SET status_toko = ? WHERE penjual_id = ?');
        $stmt->execute([$statusToko, $penjualId]);
    }
}
