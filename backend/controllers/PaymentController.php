<?php

declare(strict_types=1);

namespace TelMe\Controllers;

use TelMe\Helpers\Request;
use TelMe\Helpers\Response;
use TelMe\Services\PaymentService;

final class PaymentController
{
    private PaymentService $payments;

    public function __construct()
    {
        $this->payments = new PaymentService();
    }

    public function store(Request $request): void
    {
        $data = $this->payments->processPayment($request->userId(), $request->body());
        Response::success('Proses pembayaran selesai.', $data);
    }

    public function index(Request $request): void
    {
        Response::success('Riwayat pembayaran.', $this->payments->listByUser($request->userId()));
    }

    public function show(Request $request): void
    {
        $id = $request->paramInt('id');
        $data = $this->payments->getDetail($id, $request->userId(), $request->userRole());
        Response::success('Detail pembayaran.', $data);
    }
}
