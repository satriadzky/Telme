<?php

declare(strict_types=1);

namespace TelMe\Models;

final class DetailKeranjang
{
    public function __construct(
        private int $keranjangId,
        private int $menuId,
        private int $jumlah,
        private float $hargaSatuan,
        private ?string $catatan = null
    ) {
    }

    public function getKeranjangId(): int { return $this->keranjangId; }
    public function getMenuId(): int { return $this->menuId; }
    public function getJumlah(): int { return $this->jumlah; }
    public function getHargaSatuan(): float { return $this->hargaSatuan; }
    public function getCatatan(): ?string { return $this->catatan; }

    public function getSubtotal(): float
    {
        return round($this->hargaSatuan * $this->jumlah, 2);
    }
}
