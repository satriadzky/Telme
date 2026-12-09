<?php

declare(strict_types=1);

namespace TelMe\Controllers;

use TelMe\Helpers\Request;
use TelMe\Helpers\Response;
use TelMe\Services\MenuService;
use TelMe\Services\MerchantService;

final class MerchantController
{
    private MerchantService $merchants;
    private MenuService $menus;

    public function __construct()
    {
        $this->merchants = new MerchantService();
        $this->menus = new MenuService();
    }

    public function dashboard(Request $request): void
    {
        Response::success('Dashboard penjual.', $this->merchants->getDashboard($request->userId()));
    }

    public function showStore(Request $request): void
    {
        $store = $this->merchants->getOwnStore($request->userId());
        Response::success('Informasi toko.', $store);
    }

    public function saveStore(Request $request): void
    {
        $data = $this->merchants->createOrUpdateStore($request->userId(), $request->body());
        Response::success('Data toko berhasil disimpan.', $data);
    }

    public function uploadStorePhoto(Request $request): void
    {
        $file = $request->file('foto') ?? $request->file('photo') ?? $request->file('file');
        $data = $this->merchants->uploadStorePhoto($request->userId(), $file);
        Response::success('Foto toko berhasil diperbarui.', $data);
    }

    public function menus(Request $request): void
    {
        Response::success('Daftar menu toko Anda.', $this->menus->listByMerchantUser($request->userId()));
    }
}
