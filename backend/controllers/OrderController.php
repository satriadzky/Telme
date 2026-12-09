<?php

declare(strict_types=1);

namespace TelMe\Controllers;

use TelMe\Helpers\Request;
use TelMe\Helpers\Response;
use TelMe\Helpers\Validator;
use TelMe\Services\OrderService;

final class OrderController
{
    private OrderService $orders;

    public function __construct()
    {
        $this->orders = new OrderService();
    }

    public function store(Request $request): void
    {
        $data = $this->orders->checkout($request->userId(), $request->body());
        Response::created('Pesanan berhasil dibuat.', $data);
    }

    public function index(Request $request): void
    {
        $kelompok = Validator::str($request->query('kelompok', ''));
        $status = Validator::str($request->query('status', ''));

        $list = $this->orders->listOrders(
            $request->userId(),
            $request->userRole(),
            $kelompok !== '' ? $kelompok : null,
            $status !== '' ? $status : null
        );
        Response::success('Daftar pesanan.', $list);
    }

    public function show(Request $request): void
    {
        $id = $request->paramInt('id');
        $data = $this->orders->getDetail($id, $request->userId(), $request->userRole());
        Response::success('Detail pesanan.', $data);
    }

    public function updateStatus(Request $request): void
    {
        $id = $request->paramInt('id');
        $status = Validator::str($request->input('status', $request->input('status_pesanan', '')));
        $data = $this->orders->changeStatus($id, $request->userId(), $request->userRole(), $status);
        Response::success('Status pesanan berhasil diperbarui.', $data);
    }
}
