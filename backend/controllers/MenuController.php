<?php

declare(strict_types=1);

namespace TelMe\Controllers;

use TelMe\Helpers\Request;
use TelMe\Helpers\Response;
use TelMe\Helpers\Validator;
use TelMe\Services\MenuService;

final class MenuController
{
    private MenuService $menus;

    public function __construct()
    {
        $this->menus = new MenuService();
    }

    public function categories(Request $request): void
    {
        Response::success('Daftar kategori menu.', MenuService::CATEGORIES);
    }

    public function index(Request $request): void
    {
        $q = Validator::str($request->query('q', ''));
        $kategori = Validator::str($request->query('kategori', ''));
        $penjualRaw = $request->query('penjual_id');
        $penjualId = is_numeric($penjualRaw) && (int)$penjualRaw > 0 ? (int)$penjualRaw : null;

        $list = $this->menus->listPublic(
            $q !== '' ? $q : null,
            $kategori !== '' ? $kategori : null,
            $penjualId
        );
        Response::success('Daftar menu.', $list);
    }

    public function show(Request $request): void
    {
        $id = $request->paramInt('id');
        Response::success('Detail menu.', $this->menus->getDetail($id));
    }

    public function store(Request $request): void
    {
        $data = $this->menus->create($request->userId(), $request->body());
        Response::created('Menu berhasil disimpan.', $data);
    }

    public function update(Request $request): void
    {
        $id = $request->paramInt('id');
        $data = $this->menus->update($request->userId(), $id, $request->body());
        Response::success('Menu berhasil diperbarui.', $data);
    }

    public function updateStock(Request $request): void
    {
        $id = $request->paramInt('id');
        $data = $this->menus->updateStock($request->userId(), $id, $request->input('stok'));
        Response::success('Stok menu berhasil diperbarui.', $data);
    }

    public function updateStatus(Request $request): void
    {
        $id = $request->paramInt('id');
        $data = $this->menus->updateStatus($request->userId(), $id, $request->input('aktif'));
        Response::success('Status menu berhasil diperbarui.', $data);
    }

    public function uploadPhoto(Request $request): void
    {
        $id = $request->paramInt('id');
        $file = $request->file('foto') ?? $request->file('photo') ?? $request->file('file');
        $data = $this->menus->uploadPhoto($request->userId(), $id, $file);
        Response::success('Foto menu berhasil diperbarui.', $data);
    }

    public function destroy(Request $request): void
    {
        $id = $request->paramInt('id');
        $this->menus->delete($request->userId(), $id);
        Response::success('Menu berhasil dihapus.');
    }
}
