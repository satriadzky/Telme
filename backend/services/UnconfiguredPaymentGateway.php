<?php

declare(strict_types=1);

namespace TelMe\Services;

/**
 * Default safe adapter when no real third-party payment gateway credentials are configured.
 */
final class UnconfiguredPaymentGateway implements PaymentGatewayInterface
{
    public function charge(int $pesananId, float $amount, string $method): array
    {
        return [
            'integrated' => false,
            'is_mock' => false,
            'status' => 'unconfigured',
            'reference' => null,
            'message' => 'Integrasi payment gateway online (QRIS) belum terkonfigurasi. Gunakan pembayaran tunai atau aktifkan mode uji (PAYMENT_MOCK_ENABLED=true di development).',
        ];
    }
}
