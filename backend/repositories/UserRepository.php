<?php

declare(strict_types=1);

namespace TelMe\Repositories;

use PDO;
use TelMe\Config\Database;

final class UserRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT user_id, username, email, password_hash, nama, alamat, no_telepon, foto_profil, role, created_at
             FROM pengguna WHERE user_id = ? LIMIT 1'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByUsernameOrEmail(string $identifier): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT user_id, username, email, password_hash, nama, alamat, no_telepon, foto_profil, role, created_at
             FROM pengguna WHERE username = ? OR email = ? LIMIT 1'
        );
        $stmt->execute([$identifier, $identifier]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function existsByUsername(string $username): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM pengguna WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        return $stmt->fetchColumn() !== false;
    }

    public function existsByEmail(string $email, ?int $excludeUserId = null): bool
    {
        if ($excludeUserId !== null) {
            $stmt = $this->db->prepare('SELECT 1 FROM pengguna WHERE email = ? AND user_id <> ? LIMIT 1');
            $stmt->execute([$email, $excludeUserId]);
        } else {
            $stmt = $this->db->prepare('SELECT 1 FROM pengguna WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
        }
        return $stmt->fetchColumn() !== false;
    }

    public function create(
        string $username,
        string $email,
        string $passwordHash,
        string $nama,
        ?string $alamat,
        ?string $noTelepon,
        string $role
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO pengguna (username, email, password_hash, nama, alamat, no_telepon, role)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$username, $email, $passwordHash, $nama, $alamat, $noTelepon, $role]);
        return (int)$this->db->lastInsertId();
    }

    public function updateProfile(int $userId, string $nama, ?string $alamat, ?string $noTelepon, string $email): void
    {
        $stmt = $this->db->prepare(
            'UPDATE pengguna SET nama = ?, alamat = ?, no_telepon = ?, email = ? WHERE user_id = ?'
        );
        $stmt->execute([$nama, $alamat, $noTelepon, $email, $userId]);
    }

    public function updatePhoto(int $userId, string $photoPath): void
    {
        $stmt = $this->db->prepare('UPDATE pengguna SET foto_profil = ? WHERE user_id = ?');
        $stmt->execute([$photoPath, $userId]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAll(?string $role = null): array
    {
        if ($role !== null && $role !== '') {
            $stmt = $this->db->prepare(
                'SELECT user_id, username, email, nama, alamat, no_telepon, foto_profil, role, created_at
                 FROM pengguna WHERE role = ? ORDER BY user_id DESC'
            );
            $stmt->execute([$role]);
            return $stmt->fetchAll();
        }
        $stmt = $this->db->query(
            'SELECT user_id, username, email, nama, alamat, no_telepon, foto_profil, role, created_at
             FROM pengguna ORDER BY user_id DESC'
        );
        return $stmt->fetchAll();
    }
}
