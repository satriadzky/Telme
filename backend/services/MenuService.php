<?php

declare(strict_types=1);

namespace TelMe\Services;

use TelMe\Helpers\AppException;
use TelMe\Helpers\FileUploadHelper;
use TelMe\Helpers\Validator;
use TelMe\Models\Menu;
use TelMe\Repositories\MenuRepository;
use TelMe\Repositories\MerchantRepository;

final class MenuService
{
    public const CATEGORIES = [
        'makanan_berat',
        'makanan_ringan',
        'minuman',
        'dessert',
        'lainnya',
    ];

    private MenuRepository $menus;
    private MerchantRepository $merchants;
    private RadiusService $radius;

    public function __construct()
    {
        $this->menus = new MenuRepository();
        $this->merchants = new MerchantRepository();
        $this->radius = new RadiusService();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listPublic(?string $q = null, ?string $kategori = null, ?int $penjualId = null): array
    {
        $rows = $this->menus->listPublic($q, $kategori, $penjualId);
        $maxRadius = $this->radius->getCampusConfig()['radius_km'];
        $result = [];

        foreach ($rows as $row) {
            $dist = $this->radius->distanceFromCampusKm((float)$row['latitude'], (float)$row['longitude']);
            if ($dist > $maxRadius) {
                continue;
            }
            $item = Menu::fromRow($row)->toArray();
            $item['nama_toko'] = (string)$row['nama_toko'];
            $item['alamat_toko'] = (string)$row['alamat_toko'];
            $item['status_toko'] = (string)$row['status_toko'];
            $item['jarak_kampus_km'] = $dist;
            $result[] = $item;
        }
        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDetail(int $menuId): array
    {
        $row = $this->menus->findById($menuId);
        if ($row === null) {
            throw new AppException('Menu tidak ditemukan.', 404);
        }
        $dist = $this->radius->distanceFromCampusKm((float)$row['latitude'], (float)$row['longitude']);
        $item = Menu::fromRow($row)->toArray();
        $item['nama_toko'] = (string)$row['nama_toko'];
        $item['alamat_toko'] = (string)$row['alamat_toko'];
        $item['status_toko'] = (string)$row['status_toko'];
        $item['jarak_kampus_km'] = $dist;
        return $item;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listByMerchantUser(int $userId): array
    {
        $store = $this->requireStore($userId);
        $rows = $this->menus->listByMerchant((int)$store['penjual_id']);
        return array_map(static fn (array $r): array => Menu::fromRow($r)->toArray(), $rows);
    }

    /**
     * FR-06: Penjual menambahkan menu.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function create(int $userId, array $input): array
    {
        $store = $this->requireStore($userId);
        $data = $this->validateMenuInput($input);

        $menuId = $this->menus->create(
            (int)$store['penjual_id'],
            $data['nama_menu'],
            $data['deskripsi'],
            $data['harga'],
            $data['kategori'],
            $data['stok'],
            $data['aktif']
        );

        return $this->getDetail($menuId);
    }

    /**
     * FR-06: Penjual mengubah menu miliknya sendiri.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function update(int $userId, int $menuId, array $input): array
    {
        $this->requireOwnedMenu($userId, $menuId);
        $data = $this->validateMenuInput($input);

        $this->menus->update(
            $menuId,
            $data['nama_menu'],
            $data['deskripsi'],
            $data['harga'],
            $data['kategori'],
            $data['stok'],
            $data['aktif']
        );

        return $this->getDetail($menuId);
    }

    /**
     * @return array<string, mixed>
     */
    public function updateStock(int $userId, int $menuId, mixed $stok): array
    {
        $this->requireOwnedMenu($userId, $menuId);
        if (!is_numeric($stok) || (int)$stok < 0) {
            throw new AppException('Stok harus berupa angka >= 0.', 422, ['stok' => 'Stok tidak valid.']);
        }
        $this->menus->updateStock($menuId, (int)$stok);
        return $this->getDetail($menuId);
    }

    /**
     * @return array<string, mixed>
     */
    public function updateStatus(int $userId, int $menuId, mixed $aktif): array
    {
        $this->requireOwnedMenu($userId, $menuId);
        $boolAktif = filter_var($aktif, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($boolAktif === null) {
            throw new AppException('Status aktif harus berupa boolean.', 422, ['aktif' => 'Nilai aktif tidak valid.']);
        }
        $this->menus->updateStatus($menuId, $boolAktif);
        return $this->getDetail($menuId);
    }

    /**
     * @param array<string, mixed>|null $file
     * @return array<string, mixed>
     */
    public function uploadPhoto(int $userId, int $menuId, ?array $file): array
    {
        $this->requireOwnedMenu($userId, $menuId);
        $path = FileUploadHelper::saveImage($file, 'menus');
        $this->menus->updatePhoto($menuId, $path);
        return $this->getDetail($menuId);
    }

    public function delete(int $userId, int $menuId): void
    {
        $this->requireOwnedMenu($userId, $menuId);
        $this->menus->softDelete($menuId);
    }

    /**
     * @return array<string, mixed>
     */
    private function requireStore(int $userId): array
    {
        $store = $this->merchants->findByUserId($userId);
        if ($store === null) {
            throw new AppException('Anda harus mendaftarkan toko terlebih dahulu.', 400);
        }
        return $store;
    }

    /**
     * @return array<string, mixed>
     */
    private function requireOwnedMenu(int $userId, int $menuId): array
    {
        $store = $this->requireStore($userId);
        $menu = $this->menus->findById($menuId);
        if ($menu === null) {
            throw new AppException('Menu tidak ditemukan.', 404);
        }
        if ((int)$menu['penjual_id'] !== (int)$store['penjual_id']) {
            throw new AppException('Anda tidak berhak mengubah menu milik toko lain.', 403);
        }
        return $menu;
    }

    /**
     * @param array<string, mixed> $input
     * @return array{nama_menu: string, deskripsi: ?string, harga: float, kategori: string, stok: int, aktif: bool}
     */
    private function validateMenuInput(array $input): array
    {
        $nama = Validator::str($input['nama_menu'] ?? '');
        $deskripsi = Validator::str($input['deskripsi'] ?? '');
        $harga = $input['harga'] ?? null;
        $kategori = strtolower(Validator::str($input['kategori'] ?? 'makanan_berat'));
        $stok = $input['stok'] ?? 0;
        $aktif = array_key_exists('aktif', $input)
            ? (bool)filter_var($input['aktif'], FILTER_VALIDATE_BOOLEAN)
            : true;

        $errors = [];
        if (mb_strlen($nama) < 2) {
            $errors['nama_menu'] = 'Nama menu minimal 2 karakter.';
        }
        if (!is_numeric($harga) || (float)$harga < 0) {
            $errors['harga'] = 'Harga harus berupa angka >= 0.';
        }
        if (!in_array($kategori, self::CATEGORIES, true)) {
            $errors['kategori'] = 'Kategori menu tidak valid.';
        }
        if (!is_numeric($stok) || (int)$stok < 0) {
            $errors['stok'] = 'Stok harus berupa angka >= 0.';
        }
        Validator::throwIfErrors($errors);

        return [
            'nama_menu' => $nama,
            'deskripsi' => $deskripsi !== '' ? $deskripsi : null,
            'harga' => round((float)$harga, 2),
            'kategori' => $kategori,
            'stok' => (int)$stok,
            'aktif' => $aktif,
        ];
    }
}
