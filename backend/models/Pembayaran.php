<?php

declare(strict_types=1);

namespace TelMe\Models;

final class Pembayaran
{
    public const METODE_TUNAI = 'tunai';
    public const METODE_QRIS = 'qris';

    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_LUNAS = 'lunas';
    public const STATUS_GAGAL = 'gagal';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    public function __construct(
        private int $pembayaranId,
        private int $pesananId,
        private string $metodePembayaran,
        private float $jumlahBayar,
        private ?string $tanggalBayar,
        private string $statusPembayaran,
        private ?string $referensiGateway = null,
        private bool $isMock = false
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int)$row['pembayaran_id'],
            (int)$row['pesanan_id'],
            (string)$row['metode_pembayaran'],
            (float)$row['jumlah_bayar'],
            isset($row['tanggal_bayar']) ? (string)$row['tanggal_bayar'] : null,
            (string)$row['status_pembayaran'],
            isset($row['referensi_gateway']) ? (string)$row['referensi_gateway'] : null,
            (bool)($row['is_mock'] ?? false)
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'pembayaran_id' => $this->pembayaranId,
            'pesanan_id' => $this->pesananId,
            'metode_pembayaran' => $this->metodePembayaran,
            'jumlah_bayar' => round($this->jumlahBayar, 2),
            'tanggal_bayar' => $this->tanggalBayar,
            'status_pembayaran' => $this->statusPembayaran,
            'referensi_gateway' => $this->referensiGateway,
            'is_mock' => $this->isMock,
        ];
    }
}
