<?php

declare(strict_types=1);

namespace TelMe\Models;

final class Pesanan
{
    public const STATUS_MENUNGGU = 'menunggu_konfirmasi';
    public const STATUS_DIPROSES = 'diproses';
    public const STATUS_SIAP_DIANTAR = 'siap_diantar';
    public const STATUS_DIANTAR = 'diantar';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    /**
     * @param array<int, DetailPesanan> $items
     */
    public function __construct(
        private int $pesananId,
        private int $userId,
        private int $penjualId,
        private ?int $kurirId,
        private string $tanggalPesanan,
        private string $statusPesanan,
        private float $totalHarga,
        private string $alamatPengantaran,
        private ?string $catatan = null,
        private array $items = []
    ) {
    }

    /**
     * @param array<string, mixed> $row
     * @param array<int, DetailPesanan> $items
     */
    public static function fromRow(array $row, array $items = []): self
    {
        return new self(
            (int)$row['pesanan_id'],
            (int)$row['user_id'],
            (int)$row['penjual_id'],
            isset($row['kurir_id']) && $row['kurir_id'] !== null ? (int)$row['kurir_id'] : null,
            (string)$row['tanggal_pesanan'],
            (string)$row['status_pesanan'],
            (float)$row['total_harga'],
            (string)$row['alamat_pengantaran'],
            isset($row['catatan']) ? (string)$row['catatan'] : null,
            $items
        );
    }

    public function getPesananId(): int { return $this->pesananId; }
    public function getUserId(): int { return $this->userId; }
    public function getPenjualId(): int { return $this->penjualId; }
    public function getKurirId(): ?int { return $this->kurirId; }
    public function getStatusPesanan(): string { return $this->statusPesanan; }
    public function getTotalHarga(): float { return $this->totalHarga; }

    public function hitungTotal(): float
    {
        if ($this->items === []) {
            return round($this->totalHarga, 2);
        }
        $sum = 0.0;
        foreach ($this->items as $item) {
            $sum += $item->hitungSubtotal();
        }
        return round($sum, 2);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'pesanan_id' => $this->pesananId,
            'user_id' => $this->userId,
            'penjual_id' => $this->penjualId,
            'kurir_id' => $this->kurirId,
            'tanggal_pesanan' => $this->tanggalPesanan,
            'status_pesanan' => $this->statusPesanan,
            'total_harga' => round($this->totalHarga, 2),
            'alamat_pengantaran' => $this->alamatPengantaran,
            'catatan' => $this->catatan,
            'items' => array_map(static fn (DetailPesanan $d): array => $d->toArray(), $this->items),
        ];
    }
}
