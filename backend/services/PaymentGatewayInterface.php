<?php

declare(strict_types=1);

namespace TelMe\Services;

/**
 * Adapter interface for external online payment gateways (QRIS / E-Wallet).
 */
interface PaymentGatewayInterface
{
    /**
     * @return array{integrated: bool, is_mock: bool, status: string, reference: ?string, message: string}
     */
    public function charge(int $pesananId, float $amount, string $method): array;
}
