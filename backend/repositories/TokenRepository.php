<?php

declare(strict_types=1);

namespace TelMe\Repositories;

use PDO;
use TelMe\Config\Database;

final class TokenRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function create(int $userId, string $tokenHash, string $expiresAt): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO sesi_token (user_id, token_hash, expires_at) VALUES (?, ?, ?)'
        );
        $stmt->execute([$userId, $tokenHash, $expiresAt]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findActiveUserByTokenHash(string $tokenHash): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.user_id, p.username, p.email, p.nama, p.alamat, p.no_telepon, p.foto_profil, p.role, p.created_at
             FROM sesi_token s
             INNER JOIN pengguna p ON p.user_id = s.user_id
             WHERE s.token_hash = ? AND s.revoked_at IS NULL AND s.expires_at > NOW()
             LIMIT 1'
        );
        $stmt->execute([$tokenHash]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function revoke(string $tokenHash): void
    {
        $stmt = $this->db->prepare(
            'UPDATE sesi_token SET revoked_at = NOW() WHERE token_hash = ? AND revoked_at IS NULL'
        );
        $stmt->execute([$tokenHash]);
    }
}
