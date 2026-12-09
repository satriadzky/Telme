<?php

declare(strict_types=1);

namespace TelMe\Models;

final class Notifikasi
{
    public function __construct(
        private int $notifikasiId,
        private int $userId,
        private ?int $pesananId,
        private string $judul,
        private string $pesan,
        private string $waktu,
        private bool $statusBaca
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int)$row['notifikasi_id'],
            (int)$row['user_id'],
            isset($row['pesanan_id']) && $row['pesanan_id'] !== null ? (int)$row['pesanan_id'] : null,
            (string)$row['judul'],
            (string)$row['pesan'],
            (string)$row['waktu'],
            (bool)$row['status_baca']
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'notifikasi_id' => $this->notifikasiId,
            'user_id' => $this->userId,
            'pesanan_id' => $this->pesananId,
            'judul' => $this->judul,
            'pesan' => $this->pesan,
            'waktu' => $this->waktu,
            'status_baca' => $this->statusBaca,
        ];
    }
}
