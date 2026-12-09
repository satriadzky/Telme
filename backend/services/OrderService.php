<?php

declare(strict_types=1);

namespace TelMe\Services;

use PDO;
use TelMe\Config\Database;
use TelMe\Helpers\AppException;
use TelMe\Helpers\Validator;
use TelMe\Models\Pembayaran;
use TelMe\Models\Pesanan;
use TelMe\Repositories\CartRepository;
use TelMe\Repositories\CourierRepository;
use TelMe\Repositories\MenuRepository;
use TelMe\Repositories\MerchantRepository;
use TelMe\Repositories\OrderRepository;
use TelMe\Repositories\PaymentRepository;
use TelMe\Repositories\UserRepository;
use Throwable;

final class OrderService
{
    private PDO $db;
    private OrderRepository $orders;
    private CartRepository $carts;
    private MenuRepository $menus;
    private MerchantRepository $merchants;
    private CourierRepository $couriers;
    private PaymentRepository $payments;
    private UserRepository $users;
    private NotificationService $notifications;
    private RadiusService $radius;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
        $this->orders = new OrderRepository($this->db);
        $this->carts = new CartRepository($this->db);
        $this->menus = new MenuRepository($this->db);
        $this->merchants = new MerchantRepository($this->db);
        $this->couriers = new CourierRepository($this->db);
        $this->payments = new PaymentRepository($this->db);
        $this->users = new UserRepository($this->db);
        $this->notifications = new NotificationService($this->db);
        $this->radius = new RadiusService();
    }

    /**
     * FR-04 & FR-08: Checkout keranjang dalam satu transaksi database.
     * Harga dihitung sepenuhnya dari tabel menu di server (mencegah manipulasi harga dari Android).
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function checkout(int $userId, array $input): array
    {
        $metode = strtolower(Validator::str($input['metode_pembayaran'] ?? Pembayaran::METODE_TUNAI));
        $alamat = Validator::str($input['alamat_pengantaran'] ?? '');
        $catatan = Validator::str($input['catatan'] ?? '');

        $user = $this->users->findById($userId);
        if ($alamat === '' && $user !== null) {
            $alamat = Validator::str($user['alamat'] ?? '');
        }

        $errors = [];
        if (!in_array($metode, [Pembayaran::METODE_TUNAI, Pembayaran::METODE_QRIS], true)) {
            $errors['metode_pembayaran'] = 'Metode pembayaran harus tunai atau qris.';
        }
        if (mb_strlen($alamat) < 5) {
            $errors['alamat_pengantaran'] = 'Alamat pengantaran wajib diisi (minimal 5 karakter).';
        }
        Validator::throwIfErrors($errors);

        $cartId = $this->carts->getOrCreateCartId($userId);
        $cartItems = $this->carts->getItems($cartId);
        if ($cartItems === []) {
            throw new AppException('Keranjang masih kosong.', 422);
        }

        $penjualId = (int)$cartItems[0]['penjual_id'];
        $store = $this->merchants->findById($penjualId);
        if ($store === null || $store['status_toko'] !== 'buka') {
            throw new AppException('Restoran sedang tutup atau tidak tersedia.', 400);
        }
        if (!$this->radius->isWithinCampusRadius((float)$store['latitude'], (float)$store['longitude'])) {
            throw new AppException('Restoran berada di luar radius 2 km dari kampus.', 403);
        }

        $this->db->beginTransaction();
        try {
            $totalHarga = 0.0;
            $preparedItems = [];

            foreach ($cartItems as $ci) {
                if ((int)$ci['penjual_id'] !== $penjualId) {
                    throw new AppException('Keranjang hanya boleh berisi menu dari satu restoran.', 409);
                }
                $menuId = (int)$ci['menu_id'];
                $qty = (int)$ci['jumlah'];

                $lockedMenu = $this->menus->findByIdForUpdate($menuId);
                if ($lockedMenu === null || !(bool)$lockedMenu['aktif']) {
                    throw new AppException("Menu '{$ci['nama_menu']}' sudah tidak tersedia.", 422);
                }
                if ((int)$lockedMenu['stok'] < $qty) {
                    throw new AppException(
                        "Stok '{$lockedMenu['nama_menu']}' tidak mencukupi (tersisa {$lockedMenu['stok']}).",
                        422
                    );
                }

                $hargaSatuan = round((float)$lockedMenu['harga'], 2);
                $subtotal = round($hargaSatuan * $qty, 2);
                $totalHarga = round($totalHarga + $subtotal, 2);

                if (!$this->menus->decrementStock($menuId, $qty)) {
                    throw new AppException("Gagal mengurangi stok '{$lockedMenu['nama_menu']}'.", 409);
                }

                $preparedItems[] = [
                    'menu_id' => $menuId,
                    'nama_menu' => (string)$lockedMenu['nama_menu'],
                    'harga_satuan' => $hargaSatuan,
                    'jumlah' => $qty,
                    'subtotal' => $subtotal,
                    'catatan' => $ci['catatan'] !== null ? (string)$ci['catatan'] : null,
                ];
            }

            $pesananId = $this->orders->create(
                $userId,
                $penjualId,
                $totalHarga,
                $alamat,
                $catatan !== '' ? $catatan : null
            );

            foreach ($preparedItems as $pi) {
                $this->orders->addDetail(
                    $pesananId,
                    $pi['menu_id'],
                    $pi['nama_menu'],
                    $pi['harga_satuan'],
                    $pi['jumlah'],
                    $pi['subtotal'],
                    $pi['catatan']
                );
            }

            $this->payments->create($pesananId, $metode, $totalHarga, Pembayaran::STATUS_MENUNGGU);
            $this->orders->logStatusHistory($pesananId, null, Pesanan::STATUS_MENUNGGU, $userId);
            $this->carts->clear($cartId);

            // Notifikasi internal untuk pelanggan & penjual
            $metodeLabel = $metode === Pembayaran::METODE_TUNAI ? 'Tunai (COD)' : 'QRIS';
            $this->notifications->send(
                $userId,
                $pesananId,
                'Pesanan Dibuat',
                "Pesanan #{$pesananId} ke {$store['nama_toko']} berhasil dibuat ({$metodeLabel}). Menunggu konfirmasi penjual."
            );
            $this->notifications->send(
                (int)$store['user_id'],
                $pesananId,
                'Pesanan Baru Masuk',
                "Ada pesanan baru #{$pesananId} sebesar Rp " . number_format($totalHarga, 0, ',', '.') . " ({$metodeLabel})."
            );

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return $this->getDetail($pesananId, $userId, 'pengguna');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listOrders(int $userId, string $role, ?string $kelompok = null, ?string $status = null): array
    {
        $statuses = $this->resolveStatusFilter($kelompok, $status);

        if ($role === 'pengguna') {
            return $this->orders->listByUser($userId, $statuses);
        }
        if ($role === 'penjual') {
            $store = $this->merchants->findByUserId($userId);
            if ($store === null) {
                return [];
            }
            return $this->orders->listByMerchant((int)$store['penjual_id'], $statuses);
        }
        if ($role === 'kurir') {
            $kurir = $this->couriers->findByUserId($userId);
            if ($kurir === null) {
                return [];
            }
            return $this->orders->listByCourier((int)$kurir['kurir_id'], $statuses);
        }
        if ($role === 'admin') {
            return $this->orders->listAll();
        }

        return [];
    }

    /**
     * @return array<string, mixed>
     */
    public function getDetail(int $pesananId, int $userId, string $role): array
    {
        $order = $this->orders->findById($pesananId);
        if ($order === null) {
            throw new AppException('Pesanan tidak ditemukan.', 404);
        }

        $allowed = $role === 'admin'
            || (int)$order['user_id'] === $userId
            || (int)$order['penjual_user_id'] === $userId
            || ($order['kurir_user_id'] !== null && (int)$order['kurir_user_id'] === $userId)
            || ($role === 'kurir' && $order['kurir_id'] === null && in_array($order['status_pesanan'], [Pesanan::STATUS_DIPROSES, Pesanan::STATUS_SIAP_DIANTAR], true));

        if (!$allowed) {
            throw new AppException('Anda tidak berhak melihat pesanan ini.', 403);
        }

        $order['pesanan_id'] = (int)$order['pesanan_id'];
        $order['user_id'] = (int)$order['user_id'];
        $order['penjual_id'] = (int)$order['penjual_id'];
        $order['kurir_id'] = $order['kurir_id'] !== null ? (int)$order['kurir_id'] : null;
        $order['total_harga'] = round((float)$order['total_harga'], 2);
        $order['jumlah_bayar'] = $order['jumlah_bayar'] !== null ? round((float)$order['jumlah_bayar'], 2) : null;
        $order['is_mock'] = (bool)($order['is_mock'] ?? false);
        $order['items'] = $this->orders->getDetails($pesananId);
        $order['riwayat_status'] = $this->orders->getStatusHistory($pesananId);

        return $order;
    }

    /**
     * FR-07 & FR-05: Ubah status pesanan (pengguna hanya batal; penjual proses/siap/batal).
     *
     * @return array<string, mixed>
     */
    public function changeStatus(int $pesananId, int $userId, string $role, string $nextStatus): array
    {
        $nextStatus = strtolower(trim($nextStatus));
        $order = $this->orders->findById($pesananId);
        if ($order === null) {
            throw new AppException('Pesanan tidak ditemukan.', 404);
        }

        if ($role === 'pengguna' && (int)$order['user_id'] !== $userId) {
            throw new AppException('Anda tidak berhak mengubah pesanan ini.', 403);
        }
        if ($role === 'penjual' && (int)$order['penjual_user_id'] !== $userId) {
            throw new AppException('Anda tidak berhak mengubah pesanan milik toko lain.', 403);
        }

        $current = (string)$order['status_pesanan'];
        OrderStatusPolicy::assertTransition($role, $current, $nextStatus);

        // Jika metode QRIS dan penjual ingin memproses, pastikan sudah lunas
        if (
            $role === 'penjual'
            && $nextStatus === Pesanan::STATUS_DIPROSES
            && $order['metode_pembayaran'] === Pembayaran::METODE_QRIS
            && $order['status_pembayaran'] !== Pembayaran::STATUS_LUNAS
        ) {
            throw new AppException('Pesanan QRIS belum lunas dan belum dapat diproses.', 422);
        }

        $this->db->beginTransaction();
        try {
            $this->orders->updateStatus($pesananId, $nextStatus);
            $this->orders->logStatusHistory($pesananId, $current, $nextStatus, $userId);

            if ($nextStatus === Pesanan::STATUS_DIBATALKAN) {
                $details = $this->orders->getDetails($pesananId);
                foreach ($details as $d) {
                    $this->menus->incrementStock((int)$d['menu_id'], (int)$d['jumlah']);
                }
                if ($order['pembayaran_id'] !== null && $order['status_pembayaran'] === Pembayaran::STATUS_MENUNGGU) {
                    $this->payments->updateStatus((int)$order['pembayaran_id'], Pembayaran::STATUS_DIBATALKAN);
                }
            }

            $this->dispatchStatusNotifications($order, $nextStatus);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return $this->getDetail($pesananId, $userId, $role);
    }

    /**
     * @param array<string, mixed> $order
     */
    private function dispatchStatusNotifications(array $order, string $newStatus): void
    {
        $pesananId = (int)$order['pesanan_id'];
        $customerId = (int)$order['user_id'];
        $merchantUserId = (int)$order['penjual_user_id'];
        $toko = (string)$order['nama_toko'];

        if ($newStatus === Pesanan::STATUS_DIPROSES) {
            $this->notifications->send($customerId, $pesananId, 'Pesanan Diproses', "Pesanan #{$pesananId} sedang diproses oleh {$toko}.");
        } elseif ($newStatus === Pesanan::STATUS_SIAP_DIANTAR) {
            $this->notifications->send($customerId, $pesananId, 'Pesanan Siap Diantar', "Pesanan #{$pesananId} dari {$toko} sudah siap diambil kurir.");
            if ($order['kurir_user_id'] !== null) {
                $this->notifications->send((int)$order['kurir_user_id'], $pesananId, 'Pesanan Siap Diambil', "Pesanan #{$pesananId} di {$toko} sudah siap diambil.");
            }
        } elseif ($newStatus === Pesanan::STATUS_DIBATALKAN) {
            $this->notifications->send($customerId, $pesananId, 'Pesanan Dibatalkan', "Pesanan #{$pesananId} di {$toko} telah dibatalkan.");
            $this->notifications->send($merchantUserId, $pesananId, 'Pesanan Dibatalkan', "Pesanan #{$pesananId} telah dibatalkan.");
        }
    }

    /**
     * @return array<int, string>|null
     */
    private function resolveStatusFilter(?string $kelompok, ?string $status): ?array
    {
        if ($status !== null && $status !== '') {
            return array_values(array_filter(array_map('trim', explode(',', strtolower($status)))));
        }
        if ($kelompok === null || $kelompok === '') {
            return null;
        }
        return match (strtolower($kelompok)) {
            'belum_diterima' => [Pesanan::STATUS_MENUNGGU],
            'dalam_proses', 'aktif' => [Pesanan::STATUS_MENUNGGU, Pesanan::STATUS_DIPROSES, Pesanan::STATUS_SIAP_DIANTAR, Pesanan::STATUS_DIANTAR],
            'proses_penjual' => [Pesanan::STATUS_DIPROSES, Pesanan::STATUS_SIAP_DIANTAR, Pesanan::STATUS_DIANTAR],
            'riwayat', 'selesai' => [Pesanan::STATUS_SELESAI, Pesanan::STATUS_DIBATALKAN],
            default => null,
        };
    }
}
