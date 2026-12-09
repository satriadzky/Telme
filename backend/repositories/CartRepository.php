<?php

declare(strict_types=1);

namespace TelMe\Repositories;

use PDO;
use TelMe\Config\Database;

final class CartRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function getOrCreateCartId(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT keranjang_id FROM keranjang WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int)$id;
        }
        $ins = $this->db->prepare('INSERT INTO keranjang (user_id) VALUES (?)');
        $ins->execute([$userId]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getItems(int $keranjangId): array
    {
        $stmt = $this->db->prepare(
            'SELECT dk.keranjang_id, dk.menu_id, dk.jumlah, dk.catatan,
                    m.penjual_id, m.nama_menu, m.harga, m.stok, m.foto_menu, m.aktif, m.deleted_at,
                    p.nama_toko, p.status_toko
             FROM detail_keranjang dk
             INNER JOIN menu m ON m.menu_id = dk.menu_id
             INNER JOIN penjual p ON p.penjual_id = m.penjual_id
             WHERE dk.keranjang_id = ?
             ORDER BY dk.created_at ASC'
        );
        $stmt->execute([$keranjangId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findItem(int $keranjangId, int $menuId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM detail_keranjang WHERE keranjang_id = ? AND menu_id = ? LIMIT 1'
        );
        $stmt->execute([$keranjangId, $menuId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function upsertItem(int $keranjangId, int $menuId, int $jumlah, ?string $catatan): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO detail_keranjang (keranjang_id, menu_id, jumlah, catatan)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE jumlah = VALUES(jumlah), catatan = VALUES(catatan)'
        );
        $stmt->execute([$keranjangId, $menuId, $jumlah, $catatan]);
    }

    public function updateItem(int $keranjangId, int $menuId, int $jumlah, ?string $catatan): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE detail_keranjang SET jumlah = ?, catatan = ? WHERE keranjang_id = ? AND menu_id = ?'
        );
        $stmt->execute([$jumlah, $catatan, $keranjangId, $menuId]);
        return $stmt->rowCount() > 0;
    }

    public function deleteItem(int $keranjangId, int $menuId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM detail_keranjang WHERE keranjang_id = ? AND menu_id = ?');
        $stmt->execute([$keranjangId, $menuId]);
        return $stmt->rowCount() > 0;
    }

    public function clear(int $keranjangId): void
    {
        $stmt = $this->db->prepare('DELETE FROM detail_keranjang WHERE keranjang_id = ?');
        $stmt->execute([$keranjangId]);
    }
}
