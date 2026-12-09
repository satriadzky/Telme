<?php

declare(strict_types=1);

namespace TelMe\Controllers;

use TelMe\Helpers\Request;
use TelMe\Helpers\Response;
use TelMe\Services\ReviewService;

final class ReviewController
{
    private ReviewService $reviews;

    public function __construct()
    {
        $this->reviews = new ReviewService();
    }

    public function store(Request $request): void
    {
        $data = $this->reviews->create($request->userId(), $request->body());
        Response::created('Terima kasih atas rating dan ulasan Anda.', $data);
    }

    public function index(Request $request): void
    {
        $penjualRaw = $request->query('penjual_id');
        if (is_numeric($penjualRaw) && (int)$penjualRaw > 0) {
            Response::success('Daftar ulasan restoran.', $this->reviews->listByMerchant((int)$penjualRaw));
            return;
        }
        Response::success('Daftar ulasan Anda.', $this->reviews->listByUser($request->userId()));
    }
}
