<?php

declare(strict_types=1);

namespace TelMe\Services;

use TelMe\Helpers\AppException;
use TelMe\Helpers\Validator;
use TelMe\Models\DetailKeranjang;
use TelMe\Models\Keranjang;
use TelMe\Repositories\CartRepository;
use TelMe\Repositories\MenuRepository;

final class CartService
{
    private CartRepository $carts;
    private MenuRepository $menus;
    private RadiusService $radius;

    public function __construct()
    {
        $this->carts = new CartRepository();
        $this->menus = new MenuRepository();
        $this->radius = new RadiusService();
    }

    /**
     * @return array<string, mixed>
     */
    public function getCart(int $userId): array
    {
        $cartId = $this->carts->getOrCreateCartId($userId);
        $rows = $this->carts->getItems($cartId);

        $details = [];
        $itemsPayload = [];
        $penjualId = null;
        $namaToko = null;

        foreach ($rows as $row) {
            if ($penjualId === null) {
                $penjualId = (int)$row['penjual_id'];
                $namaToko = (string)$row['nama_toko'];
            }
            $harga = (float)$row['harga'];
            $jumlah = (int)$row['jumlah'];
            $detail = new DetailKeranjang($cartId, (int)$row['menu_id'], $jumlah, $harga, $row['catatan']);
            $details[] = $detail;

            $itemsPayload[] = [
                'menu_id' => (int)$row['menu_id'],
                'penjual_id' => (int)$row['penjual_id'],
                'nama_menu' => (string)$row['nama_menu'],
                'harga' => round($harga, 2),
                'jumlah' => $jumlah,
                'subtotal' => $detail->getSubtotal(),
                'stok' => (int)$row['stok'],
                'foto_menu' => $row['foto_menu'],
                'catatan' => $row['catatan'],
                'tersedia' => $row['deleted_at'] === null && (bool)$row['aktif'] && (int)$row['stok'] >= $jumlah && $row['status_toko'] === 'buka',
            ];
        }

        $keranjang = new Keranjang($cartId, $userId, $details);

        return [
            'keranjang_id' => $cartId,
            'user_id' => $userId,
            'penjual_id' => $penjualId,
            'nama_toko' => $namaToko,
            'total_item' => $keranjang->hitungTotalItem(),
            'total_harga' => $keranjang->hitungTotal(),
            'items' => $itemsPayload,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function addItem(int $userId, array $input): array
    {
        $menuId = isset($input['menu_id']) && is_numeric($input['menu_id']) ? (int)$input['menu_id'] : 0;
        $jumlah = isset($input['jumlah']) && is_numeric($input['jumlah']) ? (int)$input['jumlah'] : 1;
        $catatan = Validator::str($input['catatan'] ?? '');

        $errors = [];
        if ($menuId <= 0) {
            $errors['menu_id'] = 'Menu tidak valid.';
        }
        if ($jumlah < 1 || $jumlah > 99) {
            $errors['jumlah'] = 'Jumlah harus antara 1 sampai 99.';
        }
        Validator::throwIfErrors($errors);

        $menu = $this->menus->findById($menuId);
        if ($menu === null || !(bool)$menu['aktif']) {
            throw new AppException('Menu tidak ditemukan atau tidak aktif.', 404);
        }
        if ($menu['status_toko'] !== 'buka') {
            throw new AppException('Toko sedang tutup atau tidak aktif.', 400);
        }
        if (!$this->radius->isWithinCampusRadius((float)$menu['latitude'], (float)$menu['longitude'])) {
            throw new AppException('Restoran berada di luar radius 2 km dari kampus.', 403);
        }

        $cartId = $this->carts->getOrCreateCartId($userId);
        $existingItems = $this->carts->getItems($cartId);

        // Keputusan D-11: satu keranjang = satu toko
        if ($existingItems !== [] && (int)$existingItems[0]['penjual_id'] !== (int)$menu['penjual_id']) {
            throw new AppException(
                'Keranjang hanya dapat berisi menu dari satu restoran. Kosongkan keranjang terlebih dahulu untuk memesan dari restoran lain.',
                409
            );
        }

        $existingItem = $this->carts->findItem($cartId, $menuId);
        $newQty = ($existingItem !== null ? (int)$existingItem['jumlah'] : 0) + $jumlah;
        if ($newQty > 99) {
            throw new AppException('Jumlah item maksimal 99.', 422);
        }
        if ($newQty > (int)$menu['stok']) {
            throw new AppException("Stok menu tidak mencukupi (tersisa {$menu['stok']}).", 422);
        }

        $finalNote = $catatan !== '' ? $catatan : ($existingItem['catatan'] ?? null);
        $this->carts->upsertItem($cartId, $menuId, $newQty, $finalNote);

        return $this->getCart($userId);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function updateItem(int $userId, int $menuId, array $input): array
    {
        $jumlah = isset($input['jumlah']) && is_numeric($input['jumlah']) ? (int)$input['jumlah'] : -1;
        $catatan = array_key_exists('catatan', $input) ? Validator::str($input['catatan']) : null;

        $cartId = $this->carts->getOrCreateCartId($userId);
        $existing = $this->carts->findItem($cartId, $menuId);
        if ($existing === null) {
            throw new AppException('Item tidak ditemukan di keranjang.', 404);
        }

        if ($jumlah === 0) {
            $this->carts->deleteItem($cartId, $menuId);
            return $this->getCart($userId);
        }
        if ($jumlah < 1 || $jumlah > 99) {
            throw new AppException('Jumlah harus antara 1 sampai 99.', 422, ['jumlah' => 'Jumlah tidak valid.']);
        }

        $menu = $this->menus->findById($menuId);
        if ($menu === null || $jumlah > (int)$menu['stok']) {
            $stok = $menu !== null ? (int)$menu['stok'] : 0;
            throw new AppException("Stok menu tidak mencukupi (tersisa {$stok}).", 422);
        }

        $noteToSave = $catatan !== null ? ($catatan !== '' ? $catatan : null) : $existing['catatan'];
        $this->carts->updateItem($cartId, $menuId, $jumlah, $noteToSave);
        return $this->getCart($userId);
    }

    /**
     * @return array<string, mixed>
     */
    public function removeItem(int $userId, int $menuId): array
    {
        $cartId = $this->carts->getOrCreateCartId($userId);
        if (!$this->carts->deleteItem($cartId, $menuId)) {
            throw new AppException('Item tidak ditemukan di keranjang.', 404);
        }
        return $this->getCart($userId);
    }

    /**
     * @return array<string, mixed>
     */
    public function clear(int $userId): array
    {
        $cartId = $this->carts->getOrCreateCartId($userId);
        $this->carts->clear($cartId);
        return $this->getCart($userId);
    }
}
