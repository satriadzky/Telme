<?php

declare(strict_types=1);

namespace TelMe\Repositories;

use PDO;
use TelMe\Config\Database;

final class MenuRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $menuId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, p.nama_toko, p.alamat_toko, p.latitude, p.longitude, p.status_toko
             FROM menu m
             INNER JOIN penjual p ON p.penjual_id = m.penjual_id
             WHERE m.menu_id = ? AND m.deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute([$menuId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByIdForUpdate(int $menuId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, p.status_toko, p.latitude, p.longitude
             FROM menu m
             INNER JOIN penjual p ON p.penjual_id = m.penjual_id
             WHERE m.menu_id = ? AND m.deleted_at IS NULL
             FOR UPDATE'
        );
        $stmt->execute([$menuId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listPublic(?string $q = null, ?string $kategori = null, ?int $penjualId = null): array
    {
        $sql = 'SELECT m.*, p.nama_toko, p.alamat_toko, p.latitude, p.longitude, p.status_toko
                FROM menu m
                INNER JOIN penjual p ON p.penjual_id = m.penjual_id
                WHERE m.deleted_at IS NULL AND m.aktif = 1 AND p.status_toko <> \'nonaktif\'';
        $params = [];

        if ($penjualId !== null) {
            $sql .= ' AND m.penjual_id = ?';
            $params[] = $penjualId;
        }
        if ($kategori !== null && $kategori !== '') {
            $sql .= ' AND m.kategori = ?';
            $params[] = $kategori;
        }
        if ($q !== null && $q !== '') {
            $sql .= ' AND (m.nama_menu LIKE ? OR m.deskripsi LIKE ? OR p.nama_toko LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql .= ' ORDER BY m.menu_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByMerchant(int $penjualId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM menu WHERE penjual_id = ? AND deleted_at IS NULL ORDER BY menu_id DESC'
        );
        $stmt->execute([$penjualId]);
        return $stmt->fetchAll();
    }

    public function create(
        int $penjualId,
        string $namaMenu,
        ?string $deskripsi,
        float $harga,
        string $kategori,
        int $stok,
        bool $aktif = true
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO menu (penjual_id, nama_menu, deskripsi, harga, kategori, stok, aktif)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$penjualId, $namaMenu, $deskripsi, $harga, $kategori, $stok, $aktif ? 1 : 0]);
        return (int)$this->db->lastInsertId();
    }

    public function update(
        int $menuId,
        string $namaMenu,
        ?string $deskripsi,
        float $harga,
        string $kategori,
        int $stok,
        bool $aktif
    ): void {
        $stmt = $this->db->prepare(
            'UPDATE menu SET nama_menu = ?, deskripsi = ?, harga = ?, kategori = ?, stok = ?, aktif = ?
             WHERE menu_id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$namaMenu, $deskripsi, $harga, $kategori, $stok, $aktif ? 1 : 0, $menuId]);
    }

    public function updateStock(int $menuId, int $stok): void
    {
        $stmt = $this->db->prepare('UPDATE menu SET stok = ? WHERE menu_id = ? AND deleted_at IS NULL');
        $stmt->execute([$stok, $menuId]);
    }

    public function decrementStock(int $menuId, int $qty): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE menu SET stok = stok - ? WHERE menu_id = ? AND stok >= ? AND deleted_at IS NULL'
        );
        $stmt->execute([$qty, $menuId, $qty]);
        return $stmt->rowCount() > 0;
    }

    public function incrementStock(int $menuId, int $qty): void
    {
        $stmt = $this->db->prepare('UPDATE menu SET stok = stok + ? WHERE menu_id = ?');
        $stmt->execute([$qty, $menuId]);
    }

    public function updateStatus(int $menuId, bool $aktif): void
    {
        $stmt = $this->db->prepare('UPDATE menu SET aktif = ? WHERE menu_id = ? AND deleted_at IS NULL');
        $stmt->execute([$aktif ? 1 : 0, $menuId]);
    }

    public function updatePhoto(int $menuId, string $photoPath): void
    {
        $stmt = $this->db->prepare('UPDATE menu SET foto_menu = ? WHERE menu_id = ? AND deleted_at IS NULL');
        $stmt->execute([$photoPath, $menuId]);
    }

    public function softDelete(int $menuId): void
    {
        $stmt = $this->db->prepare('UPDATE menu SET deleted_at = NOW(), aktif = 0 WHERE menu_id = ?');
        $stmt->execute([$menuId]);
    }
}
