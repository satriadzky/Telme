<?php

declare(strict_types=1);

namespace TelMe\Repositories;

use PDO;
use TelMe\Config\Database;

final class PaymentRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function create(
        int $pesananId,
        string $metode,
        float $jumlahBayar,
        string $status = 'menunggu',
        ?string $referensi = null,
        bool $isMock = false
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO pembayaran (pesanan_id, metode_pembayaran, jumlah_bayar, status_pembayaran, referensi_gateway, is_mock)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$pesananId, $metode, $jumlahBayar, $status, $referensi, $isMock ? 1 : 0]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $pembayaranId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT pay.*, o.user_id, o.penjual_id, o.kurir_id, o.status_pesanan, o.total_harga,
                    p.user_id AS penjual_user_id, p.nama_toko, k.user_id AS kurir_user_id
             FROM pembayaran pay
             INNER JOIN pesanan o ON o.pesanan_id = pay.pesanan_id
             INNER JOIN penjual p ON p.penjual_id = o.penjual_id
             LEFT JOIN kurir k ON k.kurir_id = o.kurir_id
             WHERE pay.pembayaran_id = ? LIMIT 1'
        );
        $stmt->execute([$pembayaranId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByOrderId(int $pesananId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM pembayaran WHERE pesanan_id = ? LIMIT 1');
        $stmt->execute([$pesananId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT pay.*, o.status_pesanan, o.tanggal_pesanan, p.nama_toko
             FROM pembayaran pay
             INNER JOIN pesanan o ON o.pesanan_id = pay.pesanan_id
             INNER JOIN penjual p ON p.penjual_id = o.penjual_id
             WHERE o.user_id = ?
             ORDER BY pay.pembayaran_id DESC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function markPaid(int $pembayaranId, ?string $referensi = null, bool $isMock = false): void
    {
        $stmt = $this->db->prepare(
            'UPDATE pembayaran
             SET status_pembayaran = \'lunas\', tanggal_bayar = NOW(), referensi_gateway = COALESCE(?, referensi_gateway), is_mock = ?
             WHERE pembayaran_id = ?'
        );
        $stmt->execute([$referensi, $isMock ? 1 : 0, $pembayaranId]);
    }

    public function updateStatus(int $pembayaranId, string $status): void
    {
        $stmt = $this->db->prepare('UPDATE pembayaran SET status_pembayaran = ? WHERE pembayaran_id = ?');
        $stmt->execute([$status, $pembayaranId]);
    }
}
