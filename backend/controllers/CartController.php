<?php

declare(strict_types=1);

namespace TelMe\Controllers;

use TelMe\Helpers\Request;
use TelMe\Helpers\Response;
use TelMe\Services\CartService;

final class CartController
{
    private CartService $cart;

    public function __construct()
    {
        $this->cart = new CartService();
    }

    public function show(Request $request): void
    {
        Response::success('Isi keranjang.', $this->cart->getCart($request->userId()));
    }

    public function addItem(Request $request): void
    {
        $data = $this->cart->addItem($request->userId(), $request->body());
        Response::created('Menu ditambahkan ke keranjang.', $data);
    }

    public function updateItem(Request $request): void
    {
        $menuId = $request->paramInt('id');
        $data = $this->cart->updateItem($request->userId(), $menuId, $request->body());
        Response::success('Item keranjang diperbarui.', $data);
    }

    public function removeItem(Request $request): void
    {
        $menuId = $request->paramInt('id');
        $data = $this->cart->removeItem($request->userId(), $menuId);
        Response::success('Item dihapus dari keranjang.', $data);
    }

    public function clear(Request $request): void
    {
        $data = $this->cart->clear($request->userId());
        Response::success('Keranjang dikosongkan.', $data);
    }
}
