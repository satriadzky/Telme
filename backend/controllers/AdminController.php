<?php

declare(strict_types=1);

namespace TelMe\Controllers;

use TelMe\Helpers\AppException;
use TelMe\Helpers\Request;
use TelMe\Helpers\Response;
use TelMe\Helpers\Validator;
use TelMe\Repositories\MerchantRepository;
use TelMe\Repositories\OrderRepository;
use TelMe\Repositories\UserRepository;

/**
 * Minimal admin endpoints (Keputusan D-01).
 */
final class AdminController
{
    public function users(Request $request): void
    {
        $role = Validator::str($request->query('role', ''));
        $repo = new UserRepository();
        Response::success('Daftar pengguna.', $repo->listAll($role !== '' ? $role : null));
    }

    public function orders(Request $request): void
    {
        $repo = new OrderRepository();
        Response::success('Daftar seluruh pesanan.', $repo->listAll());
    }

    public function updateMerchantStatus(Request $request): void
    {
        $penjualId = $request->paramInt('id');
        $status = strtolower(Validator::str($request->input('status_toko', '')));
        if (!in_array($status, ['buka', 'tutup', 'nonaktif'], true)) {
            throw new AppException('Status toko harus buka, tutup, atau nonaktif.', 422);
        }
        $repo = new MerchantRepository();
        if ($repo->findById($penjualId) === null) {
            throw new AppException('Toko tidak ditemukan.', 404);
        }
        $repo->updateStatus($penjualId, $status);
        Response::success('Status toko diperbarui oleh admin.', $repo->findById($penjualId));
    }
}
