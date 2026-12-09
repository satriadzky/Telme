<?php

declare(strict_types=1);

namespace TelMe\Controllers;

use TelMe\Helpers\Request;
use TelMe\Helpers\Response;
use TelMe\Helpers\Validator;
use TelMe\Services\CourierService;

final class CourierController
{
    private CourierService $courier;

    public function __construct()
    {
        $this->courier = new CourierService();
    }

    public function status(Request $request): void
    {
        Response::success('Profil kurir.', $this->courier->getProfile($request->userId()));
    }

    public function updateAvailability(Request $request): void
    {
        $status = Validator::str($request->input('status_kurir', $request->input('status', '')));
        $data = $this->courier->updateAvailability($request->userId(), $status);
        Response::success('Status kurir diperbarui.', $data);
    }

    public function availableOrders(Request $request): void
    {
        Response::success('Daftar pesanan siap diantar.', $this->courier->listAvailableOrders());
    }

    public function myOrders(Request $request): void
    {
        $status = Validator::str($request->query('status', ''));
        $list = $this->courier->listAssignedOrders($request->userId(), $status !== '' ? $status : null);
        Response::success('Daftar pengiriman Anda.', $list);
    }

    public function acceptOrder(Request $request): void
    {
        $id = $request->paramInt('id');
        $data = $this->courier->acceptOrder($request->userId(), $id);
        Response::success('Pesanan pengiriman berhasil diterima.', $data);
    }

    public function updateDeliveryStatus(Request $request): void
    {
        $id = $request->paramInt('id');
        $status = Validator::str($request->input('status', $request->input('status_pesanan', '')));
        $data = $this->courier->updateDeliveryStatus($request->userId(), $id, $status);
        Response::success('Status pengiriman berhasil diperbarui.', $data);
    }
}
