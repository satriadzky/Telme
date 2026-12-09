<?php

declare(strict_types=1);

namespace TelMe\Models;

final class DetailPesanan
{
    private float $subtotal;

    public function __construct(
        private int $pesananId,
        private int $menuId,
        private string $namaMenuSaatPesan,
        private float $hargaSatuan,
        private int $jumlah,
        ?float $subtotal = null,
        private ?string $catatan = null
    ) {
        $this->subtotal = $subtotal !== null ? round($subtotal, 2) : $this->hitungSubtotal();
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int)$row['pesanan_id'],
            (int)$row['menu_id'],
            (string)$row['nama_menu_saat_pesan'],
            (float)$row['harga_satuan'],
            (int)$row['jumlah'],
            isset($row['subtotal']) ? (float)$row['subtotal'] : null,
            isset($row['catatan']) ? (string)$row['catatan'] : null
        );
    }

    public function hitungSubtotal(): float
    {
        $this->subtotal = round($this->hargaSatuan * $this->jumlah, 2);
        return $this->subtotal;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'pesanan_id' => $this->pesananId,
            'menu_id' => $this->menuId,
            'nama_menu_saat_pesan' => $this->namaMenuSaatPesan,
            'harga_satuan' => round($this->hargaSatuan, 2),
            'jumlah' => $this->jumlah,
            'subtotal' => round($this->subtotal, 2),
            'catatan' => $this->catatan,
        ];
    }
}
