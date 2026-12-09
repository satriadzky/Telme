<?php

declare(strict_types=1);

namespace TelMe\Services;

/**
 * Development-only mock payment adapter.
 * Every transaction produced here is explicitly tagged with is_mock = true.
 */
final class MockPaymentGateway implements PaymentGatewayInterface
{
    public function charge(int $pesananId, float $amount, string $method): array
    {
        $ref = 'MOCK-' . strtoupper($method) . '-' . $pesananId . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
        return [
            'integrated' => false,
            'is_mock' => true,
            'status' => 'lunas',
            'reference' => $ref,
            'message' => 'Pembayaran simulasi (MOCK - belum terintegrasi dengan payment gateway sungguhan).',
        ];
    }
}
