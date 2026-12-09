<?php

declare(strict_types=1);

namespace TelMe\Controllers;

use TelMe\Helpers\Request;
use TelMe\Helpers\Response;
use TelMe\Services\NotificationService;

final class NotificationController
{
    private NotificationService $notifications;

    public function __construct()
    {
        $this->notifications = new NotificationService();
    }

    public function index(Request $request): void
    {
        $userId = $request->userId();
        Response::success('Daftar notifikasi.', [
            'unread_count' => $this->notifications->countUnread($userId),
            'notifications' => $this->notifications->listForUser($userId),
        ]);
    }

    public function unreadCount(Request $request): void
    {
        Response::success('Jumlah notifikasi belum dibaca.', [
            'unread_count' => $this->notifications->countUnread($request->userId()),
        ]);
    }

    public function markRead(Request $request): void
    {
        $id = $request->paramInt('id');
        $this->notifications->markRead($id, $request->userId());
        Response::success('Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(Request $request): void
    {
        $this->notifications->markAllRead($request->userId());
        Response::success('Semua notifikasi ditandai sudah dibaca.');
    }
}
