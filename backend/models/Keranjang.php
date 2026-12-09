<?php

declare(strict_types=1);

namespace TelMe\Models;

final class Keranjang
{
    /**
     * @param array<int, DetailKeranjang> $items
     */
    public function __construct(
        private int $keranjangId,
        private int $userId,
        private array $items = []
    ) {
    }

    public function getKeranjangId(): int { return $this->keranjangId; }
    public function getUserId(): int { return $this->userId; }

    /**
     * @return array<int, DetailKeranjang>
     */
    public function getItems(): array { return $this->items; }

    public function hitungTotal(): float
    {
        $total = 0.0;
        foreach ($this->items as $item) {
            $total += $item->getSubtotal();
        }
        return round($total, 2);
    }

    public function hitungTotalItem(): int
    {
        $count = 0;
        foreach ($this->items as $item) {
            $count += $item->getJumlah();
        }
        return $count;
    }
}
