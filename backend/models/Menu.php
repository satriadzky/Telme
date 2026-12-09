<?php

declare(strict_types=1);

namespace TelMe\Models;

final class Menu
{
    public function __construct(
        private int $menuId,
        private int $penjualId,
        private string $namaMenu,
        private ?string $deskripsi,
        private float $harga,
        private string $kategori,
        private int $stok,
        private ?string $fotoMenu,
        private bool $aktif
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int)$row['menu_id'],
            (int)$row['penjual_id'],
            (string)$row['nama_menu'],
            isset($row['deskripsi']) ? (string)$row['deskripsi'] : null,
            (float)$row['harga'],
            (string)$row['kategori'],
            (int)$row['stok'],
            isset($row['foto_menu']) ? (string)$row['foto_menu'] : null,
            (bool)$row['aktif']
        );
    }

    public function getMenuId(): int { return $this->menuId; }
    public function getPenjualId(): int { return $this->penjualId; }
    public function getNamaMenu(): string { return $this->namaMenu; }
    public function getHarga(): float { return $this->harga; }
    public function getStok(): int { return $this->stok; }
    public function isAktif(): bool { return $this->aktif; }

    public function isTersedia(): bool
    {
        return $this->aktif && $this->stok > 0;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'menu_id' => $this->menuId,
            'penjual_id' => $this->penjualId,
            'nama_menu' => $this->namaMenu,
            'deskripsi' => $this->deskripsi,
            'harga' => round($this->harga, 2),
            'kategori' => $this->kategori,
            'stok' => $this->stok,
            'foto_menu' => $this->fotoMenu,
            'aktif' => $this->aktif,
            'tersedia' => $this->isTersedia(),
        ];
    }
}
