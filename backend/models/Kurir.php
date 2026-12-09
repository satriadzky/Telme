<?php

declare(strict_types=1);

namespace TelMe\Models;

final class Kurir
{
    public function __construct(
        private int $kurirId,
        private int $userId,
        private string $statusKurir,
        private ?string $nama = null,
        private ?string $noTelepon = null
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int)$row['kurir_id'],
            (int)$row['user_id'],
            (string)$row['status_kurir'],
            isset($row['nama']) ? (string)$row['nama'] : null,
            isset($row['no_telepon']) ? (string)$row['no_telepon'] : null
        );
    }

    public function getKurirId(): int { return $this->kurirId; }
    public function getUserId(): int { return $this->userId; }
    public function getStatusKurir(): string { return $this->statusKurir; }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'kurir_id' => $this->kurirId,
            'user_id' => $this->userId,
            'status_kurir' => $this->statusKurir,
            'nama' => $this->nama,
            'no_telepon' => $this->noTelepon,
        ];
    }
}
