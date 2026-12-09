<?php

declare(strict_types=1);

namespace TelMe\Models;

final class Pengguna
{
    public function __construct(
        private int $userId,
        private string $username,
        private string $email,
        private string $nama,
        private ?string $alamat,
        private ?string $noTelepon,
        private ?string $fotoProfil,
        private string $role,
        private ?string $createdAt = null
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int)$row['user_id'],
            (string)$row['username'],
            (string)$row['email'],
            (string)$row['nama'],
            isset($row['alamat']) ? (string)$row['alamat'] : null,
            isset($row['no_telepon']) ? (string)$row['no_telepon'] : null,
            isset($row['foto_profil']) ? (string)$row['foto_profil'] : null,
            (string)$row['role'],
            isset($row['created_at']) ? (string)$row['created_at'] : null
        );
    }

    public function getUserId(): int { return $this->userId; }
    public function getUsername(): string { return $this->username; }
    public function getEmail(): string { return $this->email; }
    public function getNama(): string { return $this->nama; }
    public function getAlamat(): ?string { return $this->alamat; }
    public function getNoTelepon(): ?string { return $this->noTelepon; }
    public function getFotoProfil(): ?string { return $this->fotoProfil; }
    public function getRole(): string { return $this->role; }
    public function getCreatedAt(): ?string { return $this->createdAt; }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'username' => $this->username,
            'email' => $this->email,
            'nama' => $this->nama,
            'alamat' => $this->alamat,
            'no_telepon' => $this->noTelepon,
            'foto_profil' => $this->fotoProfil,
            'role' => $this->role,
            'created_at' => $this->createdAt,
        ];
    }
}
