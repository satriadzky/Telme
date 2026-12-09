<?php

declare(strict_types=1);

namespace TelMe\Services;

use PDO;
use TelMe\Config\Database;
use TelMe\Helpers\AppException;
use TelMe\Helpers\Validator;
use TelMe\Models\Pembayaran;
use TelMe\Models\Pesanan;
use TelMe\Repositories\CourierRepository;
use TelMe\Repositories\OrderRepository;
use TelMe\Repositories\PaymentRepository;
use Throwable;

final class CourierService
{
    private const VALID_STATUSES = ['tersedia', 'sibuk', 'nonaktif'];

    private PDO $db;
    private CourierRepository $couriers;
    private OrderRepository $orders;
    private PaymentRepository $payments;
    private NotificationService $notifications;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
        $this->couriers = new CourierRepository($this->db);
        $this->orders = new OrderRepository($this->db);
        $this->payments = new PaymentRepository($this->db);
        $this->notifications = new NotificationService($this->db);
    }

    /**
     * @return array<string, mixed>
     */
    public function getProfile(int $userId): array
    {
        $row = $this->couriers->findByUserId($userId);
        if ($row === null) {
            $this->couriers->createForUser($userId);
            $row = $this->couriers->findByUserId($userId);
        }
        return $row ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public function updateAvailability(int $userId, string $status): array
    {
        $status = strtolower(Validator::str($status));
        if (!in_array($status, self::VALID_STATUSES, true)) {
            throw new AppException('Status kurir harus tersedia, sibuk, atau nonaktif.', 422);
        }
        $kurir = $this->getProfile($userId);
        $this->couriers->updateStatus((int)$kurir['kurir_id'], $status);
        return $this->getProfile($userId);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAvailableOrders(): array
    {
        return $this->orders->listAvailableForCourier();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAssignedOrders(int $userId, ?string $status = null): array
    {
        $kurir = $this->getProfile($userId);
        $statuses = $status !== null && $status !== ''
            ? array_values(array_filter(array_map('trim', explode(',', strtolower($status)))))
            : null;
        return $this->orders->listByCourier((int)$kurir['kurir_id'], $statuses);
    }

    /**
     * Kurir menerima pesanan pengantaran secara atomik.
     *
     * @return array<string, mixed>
     */
    public function acceptOrder(int $userId, int $pesananId): array
    {
        $kurir = $this->getProfile($userId);
        if ($kurir['status_kurir'] === 'nonaktif') {
            throw new AppException('Akun kurir sedang nonaktif.', 403);
        }

        $order = $this->orders->findById($pesananId);
        if ($order === null) {
            throw new AppException('Pesanan tidak ditemukan.', 404);
        }

        if (!$this->orders->assignCourierAtomic($pesananId, (int)$kurir['kurir_id'])) {
            throw new AppException('Pesanan sudah diambil kurir lain atau belum siap diambil.', 409);
        }

        $this->couriers->updateStatus((int)$kurir['kurir_id'], 'sibuk');

        $this->notifications->send(
            (int)$order['user_id'],
            $pesananId,
            'Kurir Ditemukan',
            "Kurir {$kurir['nama']} telah menerima pesanan #{$pesananId} Anda."
        );
        $this->notifications->send(
            (int)$order['penjual_user_id'],
            $pesananId,
            'Kurir Menuju Toko',
            "Kurir {$kurir['nama']} akan mengambil pesanan #{$pesananId}."
        );

        return (new OrderService($this->db))->getDetail($pesananId, $userId, 'kurir');
    }

    /**
     * Kurir memperbarui status pengantaran: siap_diantar -> diantar -> selesai.
     *
     * @return array<string, mixed>
     */
    public function updateDeliveryStatus(int $userId, int $pesananId, string $nextStatus): array
    {
        $nextStatus = strtolower(Validator::str($nextStatus));
        $kurir = $this->getProfile($userId);
        $order = $this->orders->findById($pesananId);

        if ($order === null) {
            throw new AppException('Pesanan tidak ditemukan.', 404);
        }
        if ((int)$order['kurir_id'] !== (int)$kurir['kurir_id']) {
            throw new AppException('Pesanan ini bukan tugas pengiriman Anda.', 403);
        }

        $current = (string)$order['status_pesanan'];
        OrderStatusPolicy::assertTransition('kurir', $current, $nextStatus);

        $this->db->beginTransaction();
        try {
            $this->orders->updateStatus($pesananId, $nextStatus);
            $this->orders->logStatusHistory($pesananId, $current, $nextStatus, $userId);

            if ($nextStatus === Pesanan::STATUS_DIANTAR) {
                $this->notifications->send(
                    (int)$order['user_id'],
                    $pesananId,
                    'Pesanan Diantarkan',
                    "Pesanan #{$pesananId} sedang diantarkan oleh kurir {$kurir['nama']}."
                );
            } elseif ($nextStatus === Pesanan::STATUS_SELESAI) {
                // Konfirmasi pembayaran tunai otomatis saat pesanan selesai diterima
                if (
                    $order['pembayaran_id'] !== null
                    && $order['metode_pembayaran'] === Pembayaran::METODE_TUNAI
                    && $order['status_pembayaran'] !== Pembayaran::STATUS_LUNAS
                ) {
                    $this->payments->markPaid((int)$order['pembayaran_id'], 'COD-CONFIRMED-BY-COURIER', false);
                }
                $this->couriers->updateStatus((int)$kurir['kurir_id'], 'tersedia');

                $this->notifications->send(
                    (int)$order['user_id'],
                    $pesananId,
                    'Pesanan Selesai',
                    "Pesanan #{$pesananId} telah tiba. Jangan lupa berikan rating dan ulasan!"
                );
                $this->notifications->send(
                    (int)$order['penjual_user_id'],
                    $pesananId,
                    'Pesanan Selesai',
                    "Pesanan #{$pesananId} telah selesai diantarkan kepada pelanggan."
                );
            }

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return (new OrderService($this->db))->getDetail($pesananId, $userId, 'kurir');
    }
}
