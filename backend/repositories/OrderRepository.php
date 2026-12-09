<?php

declare(strict_types=1);

namespace TelMe\Repositories;

use PDO;
use TelMe\Config\Database;

final class OrderRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function create(
        int $userId,
        int $penjualId,
        float $totalHarga,
        string $alamatPengantaran,
        ?string $catatan
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO pesanan (user_id, penjual_id, status_pesanan, total_harga, alamat_pengantaran, catatan)
             VALUES (?, ?, \'menunggu_konfirmasi\', ?, ?, ?)'
        );
        $stmt->execute([$userId, $penjualId, $totalHarga, $alamatPengantaran, $catatan]);
        return (int)$this->db->lastInsertId();
    }

    public function addDetail(
        int $pesananId,
        int $menuId,
        string $namaMenuSaatPesan,
        float $hargaSatuan,
        int $jumlah,
        float $subtotal,
        ?string $catatan
    ): void {
        $stmt = $this->db->prepare(
            'INSERT INTO detail_pesanan (pesanan_id, menu_id, nama_menu_saat_pesan, harga_satuan, jumlah, subtotal, catatan)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$pesananId, $menuId, $namaMenuSaatPesan, $hargaSatuan, $jumlah, $subtotal, $catatan]);
    }

    public function logStatusHistory(int $pesananId, ?string $oldStatus, string $newStatus, ?int $changedBy): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO riwayat_status_pesanan (pesanan_id, status_lama, status_baru, diubah_oleh)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$pesananId, $oldStatus, $newStatus, $changedBy]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $pesananId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT o.*,
                    u.nama AS nama_pelanggan, u.no_telepon AS telepon_pelanggan,
                    p.user_id AS penjual_user_id, p.nama_toko, p.alamat_toko, p.kontak AS kontak_toko,
                    p.latitude AS toko_latitude, p.longitude AS toko_longitude, p.foto_toko,
                    k.user_id AS kurir_user_id, uk.nama AS nama_kurir, uk.no_telepon AS telepon_kurir,
                    pay.pembayaran_id, pay.metode_pembayaran, pay.jumlah_bayar, pay.status_pembayaran, pay.tanggal_bayar, pay.referensi_gateway, pay.is_mock,
                    rev.ulasan_id, rev.nilai_rating, rev.komentar AS komentar_ulasan
             FROM pesanan o
             INNER JOIN pengguna u ON u.user_id = o.user_id
             INNER JOIN penjual p ON p.penjual_id = o.penjual_id
             LEFT JOIN kurir k ON k.kurir_id = o.kurir_id
             LEFT JOIN pengguna uk ON uk.user_id = k.user_id
             LEFT JOIN pembayaran pay ON pay.pesanan_id = o.pesanan_id
             LEFT JOIN ulasan rev ON rev.pesanan_id = o.pesanan_id
             WHERE o.pesanan_id = ?
             LIMIT 1'
        );
        $stmt->execute([$pesananId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getDetails(int $pesananId): array
    {
        $stmt = $this->db->prepare(
            'SELECT dp.*, m.foto_menu
             FROM detail_pesanan dp
             LEFT JOIN menu m ON m.menu_id = dp.menu_id
             WHERE dp.pesanan_id = ?
             ORDER BY dp.detail_pesanan_id ASC'
        );
        $stmt->execute([$pesananId]);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getStatusHistory(int $pesananId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.*, u.nama AS diubah_oleh_nama
             FROM riwayat_status_pesanan r
             LEFT JOIN pengguna u ON u.user_id = r.diubah_oleh
             WHERE r.pesanan_id = ?
             ORDER BY r.riwayat_id ASC'
        );
        $stmt->execute([$pesananId]);
        return $stmt->fetchAll();
    }

    /**
     * @param array<int, string>|null $statuses
     * @return array<int, array<string, mixed>>
     */
    public function listByUser(int $userId, ?array $statuses = null): array
    {
        $sql = 'SELECT o.*, p.nama_toko, p.foto_toko, p.alamat_toko,
                       pay.metode_pembayaran, pay.status_pembayaran,
                       rev.ulasan_id, rev.nilai_rating
                FROM pesanan o
                INNER JOIN penjual p ON p.penjual_id = o.penjual_id
                LEFT JOIN pembayaran pay ON pay.pesanan_id = o.pesanan_id
                LEFT JOIN ulasan rev ON rev.pesanan_id = o.pesanan_id
                WHERE o.user_id = ?';
        $params = [$userId];
        if ($statuses !== null && $statuses !== []) {
            $placeholders = implode(',', array_fill(0, count($statuses), '?'));
            $sql .= " AND o.status_pesanan IN ({$placeholders})";
            $params = array_merge($params, $statuses);
        }
        $sql .= ' ORDER BY o.tanggal_pesanan DESC, o.pesanan_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @param array<int, string>|null $statuses
     * @return array<int, array<string, mixed>>
     */
    public function listByMerchant(int $penjualId, ?array $statuses = null): array
    {
        $sql = 'SELECT o.*, u.nama AS nama_pelanggan, u.no_telepon AS telepon_pelanggan,
                       p.nama_toko, pay.metode_pembayaran, pay.status_pembayaran
                FROM pesanan o
                INNER JOIN pengguna u ON u.user_id = o.user_id
                INNER JOIN penjual p ON p.penjual_id = o.penjual_id
                LEFT JOIN pembayaran pay ON pay.pesanan_id = o.pesanan_id
                WHERE o.penjual_id = ?';
        $params = [$penjualId];
        if ($statuses !== null && $statuses !== []) {
            $placeholders = implode(',', array_fill(0, count($statuses), '?'));
            $sql .= " AND o.status_pesanan IN ({$placeholders})";
            $params = array_merge($params, $statuses);
        }
        $sql .= ' ORDER BY o.tanggal_pesanan DESC, o.pesanan_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAvailableForCourier(): array
    {
        $stmt = $this->db->query(
            'SELECT o.*, u.nama AS nama_pelanggan, p.nama_toko, p.alamat_toko,
                    p.latitude AS toko_latitude, p.longitude AS toko_longitude,
                    pay.metode_pembayaran, pay.status_pembayaran
             FROM pesanan o
             INNER JOIN pengguna u ON u.user_id = o.user_id
             INNER JOIN penjual p ON p.penjual_id = o.penjual_id
             LEFT JOIN pembayaran pay ON pay.pesanan_id = o.pesanan_id
             WHERE o.kurir_id IS NULL AND o.status_pesanan IN (\'diproses\', \'siap_diantar\')
             ORDER BY o.tanggal_pesanan ASC'
        );
        return $stmt->fetchAll();
    }

    /**
     * @param array<int, string>|null $statuses
     * @return array<int, array<string, mixed>>
     */
    public function listByCourier(int $kurirId, ?array $statuses = null): array
    {
        $sql = 'SELECT o.*, u.nama AS nama_pelanggan, u.no_telepon AS telepon_pelanggan,
                       p.nama_toko, p.alamat_toko, p.latitude AS toko_latitude, p.longitude AS toko_longitude,
                       pay.metode_pembayaran, pay.status_pembayaran
                FROM pesanan o
                INNER JOIN pengguna u ON u.user_id = o.user_id
                INNER JOIN penjual p ON p.penjual_id = o.penjual_id
                LEFT JOIN pembayaran pay ON pay.pesanan_id = o.pesanan_id
                WHERE o.kurir_id = ?';
        $params = [$kurirId];
        if ($statuses !== null && $statuses !== []) {
            $placeholders = implode(',', array_fill(0, count($statuses), '?'));
            $sql .= " AND o.status_pesanan IN ({$placeholders})";
            $params = array_merge($params, $statuses);
        }
        $sql .= ' ORDER BY o.tanggal_pesanan DESC, o.pesanan_id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAll(): array
    {
        $stmt = $this->db->query(
            'SELECT o.*, u.nama AS nama_pelanggan, p.nama_toko,
                    pay.metode_pembayaran, pay.status_pembayaran
             FROM pesanan o
             INNER JOIN pengguna u ON u.user_id = o.user_id
             INNER JOIN penjual p ON p.penjual_id = o.penjual_id
             LEFT JOIN pembayaran pay ON pay.pesanan_id = o.pesanan_id
             ORDER BY o.pesanan_id DESC'
        );
        return $stmt->fetchAll();
    }

    public function updateStatus(int $pesananId, string $newStatus): void
    {
        $stmt = $this->db->prepare('UPDATE pesanan SET status_pesanan = ? WHERE pesanan_id = ?');
        $stmt->execute([$newStatus, $pesananId]);
    }

    /**
     * Atomic assignment: only succeeds if kurir_id is still NULL and order is ready/processing.
     */
    public function assignCourierAtomic(int $pesananId, int $kurirId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE pesanan SET kurir_id = ?
             WHERE pesanan_id = ? AND kurir_id IS NULL
               AND status_pesanan IN (\'diproses\', \'siap_diantar\')'
        );
        $stmt->execute([$kurirId, $pesananId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * @return array<string, mixed>
     */
    public function getMerchantStats(int $penjualId): array
    {
        $stmt = $this->db->prepare(
            'SELECT
                COUNT(*) AS total_pesanan,
                SUM(CASE WHEN status_pesanan = \'menunggu_konfirmasi\' THEN 1 ELSE 0 END) AS menunggu_konfirmasi,
                SUM(CASE WHEN status_pesanan IN (\'diproses\', \'siap_diantar\', \'diantar\') THEN 1 ELSE 0 END) AS dalam_proses,
                SUM(CASE WHEN status_pesanan = \'selesai\' THEN 1 ELSE 0 END) AS selesai,
                COALESCE(SUM(CASE WHEN status_pesanan = \'selesai\' THEN total_harga ELSE 0 END), 0) AS total_pendapatan
             FROM pesanan WHERE penjual_id = ?'
        );
        $stmt->execute([$penjualId]);
        $row = $stmt->fetch();
        return $row ?: [];
    }
}
