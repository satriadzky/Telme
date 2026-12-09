<?php

declare(strict_types=1);

namespace TelMe\Models;

final class Ulasan
{
    public function __construct(
        private int $ulasanId,
        private int $pesananId,
        private int $userId,
        private int $nilaiRating,
        private ?string $komentar,
        private string $tanggalUlasan,
        private ?string $namaPengguna = null
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int)$row['ulasan_id'],
            (int)$row['pesanan_id'],
            (int)$row['user_id'],
            (int)$row['nilai_rating'],
            isset($row['komentar']) ? (string)$row['komentar'] : null,
            (string)$row['tanggal_ulasan'],
            isset($row['nama_pengguna']) ? (string)$row['nama_pengguna'] : null
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'ulasan_id' => $this->ulasanId,
            'pesanan_id' => $this->pesananId,
            'user_id' => $this->userId,
            'nama_pengguna' => $this->namaPengguna,
            'nilai_rating' => $this->nilaiRating,
            'komentar' => $this->komentar,
            'tanggal_ulasan' => $this->tanggalUlasan,
        ];
    }
}
