<?php

declare(strict_types=1);

namespace TelMe\Services;

use TelMe\Helpers\AppException;
use TelMe\Models\Pesanan;

/**
 * State machine rules for order status transitions (Keputusan D-10).
 */
final class OrderStatusPolicy
{
    /** @var array<string, array<string, array<int, string>>> */
    private const ALLOWED = [
        'pengguna' => [
            Pesanan::STATUS_MENUNGGU => [Pesanan::STATUS_DIBATALKAN],
        ],
        'penjual' => [
            Pesanan::STATUS_MENUNGGU => [Pesanan::STATUS_DIPROSES, Pesanan::STATUS_DIBATALKAN],
            Pesanan::STATUS_DIPROSES => [Pesanan::STATUS_SIAP_DIANTAR, Pesanan::STATUS_DIBATALKAN],
        ],
        'kurir' => [
            Pesanan::STATUS_SIAP_DIANTAR => [Pesanan::STATUS_DIANTAR],
            Pesanan::STATUS_DIANTAR => [Pesanan::STATUS_SELESAI],
        ],
    ];

    public static function assertTransition(string $role, string $currentStatus, string $nextStatus): void
    {
        $allowedNext = self::ALLOWED[$role][$currentStatus] ?? [];
        if (!in_array($nextStatus, $allowedNext, true)) {
            throw new AppException(
                "Transisi status pesanan dari '{$currentStatus}' ke '{$nextStatus}' tidak diizinkan untuk role {$role}.",
                422
            );
        }
    }
}
