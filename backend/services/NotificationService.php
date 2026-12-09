<?php

declare(strict_types=1);

namespace TelMe\Services;

use PDO;
use TelMe\Helpers\AppException;
use TelMe\Models\Notifikasi;
use TelMe\Repositories\NotificationRepository;

final class NotificationService
{
    private NotificationRepository $repo;

    public function __construct(?PDO $db = null)
    {
        $this->repo = new NotificationRepository($db);
    }

    public function send(int $userId, ?int $pesananId, string $judul, string $pesan): int
    {
        return $this->repo->create($userId, $pesananId, $judul, $pesan);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listForUser(int $userId): array
    {
        $rows = $this->repo->listByUser($userId);
        return array_map(static fn (array $r): array => Notifikasi::fromRow($r)->toArray(), $rows);
    }

    public function countUnread(int $userId): int
    {
        return $this->repo->countUnread($userId);
    }

    public function markRead(int $notifikasiId, int $userId): void
    {
        if (!$this->repo->markRead($notifikasiId, $userId)) {
            throw new AppException('Notifikasi tidak ditemukan.', 404);
        }
    }

    public function markAllRead(int $userId): void
    {
        $this->repo->markAllRead($userId);
    }
}
