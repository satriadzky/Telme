<?php

declare(strict_types=1);

namespace TelMe\Models;

final class Penjual
{
    public function __construct(
        private int $penjualId,
        private int $userId,
        private string $namaToko,
        private string $alamatToko,
        private string $kontak,
        private ?string $fotoToko,
        private float $latitude,
        private float $longitude,
        private string $statusToko
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int)$row['penjual_id'],
            (int)$row['user_id'],
            (string)$row['nama_toko'],
            (string)$row['alamat_toko'],
            (string)$row['kontak'],
            isset($row['foto_toko']) ? (string)$row['foto_toko'] : null,
            (float)$row['latitude'],
            (float)$row['longitude'],
            (string)$row['status_toko']
        );
    }

    public function getPenjualId(): int { return $this->penjualId; }
    public function getUserId(): int { return $this->userId; }
    public function getNamaToko(): string { return $this->namaToko; }
    public function getAlamatToko(): string { return $this->alamatToko; }
    public function getKontak(): string { return $this->kontak; }
    public function getFotoToko(): ?string { return $this->fotoToko; }
    public function getLatitude(): float { return $this->latitude; }
    public function getLongitude(): float { return $this->longitude; }
    public function getStatusToko(): string { return $this->statusToko; }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'penjual_id' => $this->penjualId,
            'user_id' => $this->userId,
            'nama_toko' => $this->namaToko,
            'alamat_toko' => $this->alamatToko,
            'kontak' => $this->kontak,
            'foto_toko' => $this->fotoToko,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'status_toko' => $this->statusToko,
        ];
    }
}
