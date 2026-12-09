<?php

declare(strict_types=1);

namespace TelMe\Services;

use TelMe\Helpers\AppException;
use TelMe\Helpers\Validator;
use TelMe\Models\Pesanan;
use TelMe\Repositories\OrderRepository;
use TelMe\Repositories\ReviewRepository;

final class ReviewService
{
    private ReviewRepository $reviews;
    private OrderRepository $orders;
    private NotificationService $notifications;

    public function __construct()
    {
        $this->reviews = new ReviewRepository();
        $this->orders = new OrderRepository();
        $this->notifications = new NotificationService();
    }

    /**
     * FR-09: Memberi rating (1-5) dan ulasan untuk pesanan yang sudah selesai.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function create(int $userId, array $input): array
    {
        $pesananId = isset($input['pesanan_id']) && is_numeric($input['pesanan_id']) ? (int)$input['pesanan_id'] : 0;
        $rating = isset($input['nilai_rating']) && is_numeric($input['nilai_rating']) ? (int)$input['nilai_rating'] : 0;
        $komentar = Validator::str($input['komentar'] ?? '');

        $errors = [];
        if ($pesananId <= 0) {
            $errors['pesanan_id'] = 'ID pesanan wajib diisi.';
        }
        if ($rating < 1 || $rating > 5) {
            $errors['nilai_rating'] = 'Rating harus antara 1 sampai 5 bintang.';
        }
        if (mb_strlen($komentar) > 500) {
            $errors['komentar'] = 'Komentar maksimal 500 karakter.';
        }
        Validator::throwIfErrors($errors);

        $order = $this->orders->findById($pesananId);
        if ($order === null) {
            throw new AppException('Pesanan tidak ditemukan.', 404);
        }
        if ((int)$order['user_id'] !== $userId) {
            throw new AppException('Anda hanya dapat memberi ulasan pada pesanan Anda sendiri.', 403);
        }
        if ($order['status_pesanan'] !== Pesanan::STATUS_SELESAI) {
            throw new AppException('Ulasan hanya dapat diberikan setelah pesanan selesai.', 422);
        }
        if ($this->reviews->existsForOrder($pesananId)) {
            throw new AppException('Pesanan ini sudah pernah diberikan ulasan.', 409);
        }

        $ulasanId = $this->reviews->create($pesananId, $userId, $rating, $komentar !== '' ? $komentar : null);

        $this->notifications->send(
            (int)$order['penjual_user_id'],
            $pesananId,
            'Ulasan Baru',
            "Pelanggan memberikan rating {$rating}/5 untuk pesanan #{$pesananId}."
        );

        return [
            'ulasan_id' => $ulasanId,
            'pesanan_id' => $pesananId,
            'user_id' => $userId,
            'nilai_rating' => $rating,
            'komentar' => $komentar !== '' ? $komentar : null,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByMerchant(int $penjualId): array
    {
        return $this->reviews->listByMerchant($penjualId);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByUser(int $userId): array
    {
        return $this->reviews->listByUser($userId);
    }
}
