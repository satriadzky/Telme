<?php

declare(strict_types=1);

namespace TelMe\Services;

use PDO;
use TelMe\Config\Database;
use TelMe\Config\Env;
use TelMe\Helpers\AppException;
use TelMe\Helpers\Validator;
use TelMe\Models\Pembayaran;
use TelMe\Models\Pesanan;
use TelMe\Repositories\OrderRepository;
use TelMe\Repositories\PaymentRepository;

final class PaymentService
{
    private PaymentRepository $payments;
    private OrderRepository $orders;
    private NotificationService $notifications;
    private PaymentGatewayInterface $gateway;

    public function __construct(?PDO $db = null, ?PaymentGatewayInterface $gateway = null)
    {
        $pdo = $db ?? Database::getConnection();
        $this->payments = new PaymentRepository($pdo);
        $this->orders = new OrderRepository($pdo);
        $this->notifications = new NotificationService($pdo);
        $this->gateway = $gateway ?? self::resolveGateway();
    }

    public static function resolveGateway(): PaymentGatewayInterface
    {
        $isDev = strtolower((string)Env::get('APP_ENV', 'development')) === 'development';
        $mockOn = Env::getBool('PAYMENT_MOCK_ENABLED', false);
        if ($isDev && $mockOn) {
            return new MockPaymentGateway();
        }
        return new UnconfiguredPaymentGateway();
    }

    /**
     * Proses pembayaran untuk pesanan (validasi kepemilikan & nominal server-side).
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function processPayment(int $userId, array $input): array
    {
        $pesananId = isset($input['pesanan_id']) && is_numeric($input['pesanan_id']) ? (int)$input['pesanan_id'] : 0;
        $metode = strtolower(Validator::str($input['metode_pembayaran'] ?? ''));

        if ($pesananId <= 0) {
            throw new AppException('ID pesanan tidak valid.', 422, ['pesanan_id' => 'Wajib diisi.']);
        }

        $order = $this->orders->findById($pesananId);
        if ($order === null) {
            throw new AppException('Pesanan tidak ditemukan.', 404);
        }
        if ((int)$order['user_id'] !== $userId) {
            throw new AppException('Anda tidak berhak membayar pesanan milik pengguna lain.', 403);
        }
        if ($order['status_pesanan'] === Pesanan::STATUS_DIBATALKAN) {
            throw new AppException('Pesanan sudah dibatalkan.', 422);
        }

        $payment = $this->payments->findByOrderId($pesananId);
        if ($payment === null) {
            throw new AppException('Data pembayaran untuk pesanan ini tidak ditemukan.', 404);
        }
        if ($payment['status_pembayaran'] === Pembayaran::STATUS_LUNAS) {
            throw new AppException('Pesanan ini sudah lunas.', 409);
        }

        // Validasi nominal bila klien mengirim jumlah_bayar (pencegahan manipulasi nominal)
        $expectedAmount = round((float)$order['total_harga'], 2);
        if (isset($input['jumlah_bayar']) && is_numeric($input['jumlah_bayar'])) {
            $sent = round((float)$input['jumlah_bayar'], 2);
            if (abs($sent - $expectedAmount) > 0.01) {
                throw new AppException('Nominal pembayaran tidak sesuai dengan total pesanan.', 422);
            }
        }

        $effectiveMethod = $metode !== '' ? $metode : (string)$payment['metode_pembayaran'];
        if (!in_array($effectiveMethod, [Pembayaran::METODE_TUNAI, Pembayaran::METODE_QRIS], true)) {
            throw new AppException('Metode pembayaran harus tunai atau qris.', 422);
        }

        if ($effectiveMethod === Pembayaran::METODE_TUNAI) {
            // Tunai dibayar saat pesanan tiba; penjual & kurir mendapat pemberitahuan (SKPL UC#8)
            $this->notifications->send(
                (int)$order['penjual_user_id'],
                $pesananId,
                'Pembayaran Tunai',
                "Pesanan #{$pesananId} menggunakan metode pembayaran tunai sebesar Rp " . number_format($expectedAmount, 0, ',', '.') . '.'
            );
            $fresh = $this->payments->findById((int)$payment['pembayaran_id']);
            return [
                'pembayaran' => Pembayaran::fromRow($fresh ?? $payment)->toArray(),
                'gateway_integrated' => false,
                'catatan' => 'Pembayaran tunai akan dikonfirmasi oleh kurir saat pesanan diterima.',
            ];
        }

        // Pembayaran online (QRIS) melalui adapter
        $result = $this->gateway->charge($pesananId, $expectedAmount, $effectiveMethod);
        if ($result['status'] === 'unconfigured') {
            throw new AppException($result['message'], 501);
        }

        if ($result['status'] === Pembayaran::STATUS_LUNAS) {
            $this->payments->markPaid((int)$payment['pembayaran_id'], $result['reference'], $result['is_mock']);
            $this->notifications->send(
                $userId,
                $pesananId,
                'Pembayaran Berhasil',
                "Pembayaran pesanan #{$pesananId} sebesar Rp " . number_format($expectedAmount, 0, ',', '.') . ' telah diterima.'
            );
            $this->notifications->send(
                (int)$order['penjual_user_id'],
                $pesananId,
                'Pembayaran Diterima',
                "Pembayaran untuk pesanan #{$pesananId} telah lunas."
            );
        }

        $fresh = $this->payments->findById((int)$payment['pembayaran_id']);
        return [
            'pembayaran' => Pembayaran::fromRow($fresh ?? $payment)->toArray(),
            'gateway_integrated' => $result['integrated'],
            'catatan' => $result['message'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByUser(int $userId): array
    {
        return $this->payments->listByUser($userId);
    }

    /**
     * @return array<string, mixed>
     */
    public function getDetail(int $pembayaranId, int $userId, string $role): array
    {
        $row = $this->payments->findById($pembayaranId);
        if ($row === null) {
            throw new AppException('Data pembayaran tidak ditemukan.', 404);
        }

        $allowed = $role === 'admin'
            || (int)$row['user_id'] === $userId
            || (int)$row['penjual_user_id'] === $userId
            || ($row['kurir_user_id'] !== null && (int)$row['kurir_user_id'] === $userId);

        if (!$allowed) {
            throw new AppException('Anda tidak berhak melihat pembayaran ini.', 403);
        }

        return [
            'pembayaran_id' => (int)$row['pembayaran_id'],
            'pesanan_id' => (int)$row['pesanan_id'],
            'nama_toko' => (string)$row['nama_toko'],
            'metode_pembayaran' => (string)$row['metode_pembayaran'],
            'jumlah_bayar' => round((float)$row['jumlah_bayar'], 2),
            'tanggal_bayar' => $row['tanggal_bayar'],
            'status_pembayaran' => (string)$row['status_pembayaran'],
            'referensi_gateway' => $row['referensi_gateway'],
            'is_mock' => (bool)$row['is_mock'],
            'status_pesanan' => (string)$row['status_pesanan'],
        ];
    }
}
