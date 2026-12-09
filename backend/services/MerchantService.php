<?php

declare(strict_types=1);

namespace TelMe\Services;

use TelMe\Helpers\AppException;
use TelMe\Helpers\FileUploadHelper;
use TelMe\Helpers\Validator;
use TelMe\Repositories\MenuRepository;
use TelMe\Repositories\MerchantRepository;
use TelMe\Repositories\OrderRepository;

final class MerchantService
{
    private const VALID_STATUSES = ['buka', 'tutup'];

    private MerchantRepository $merchants;
    private MenuRepository $menus;
    private OrderRepository $orders;
    private RadiusService $radius;

    public function __construct()
    {
        $this->merchants = new MerchantRepository();
        $this->menus = new MenuRepository();
        $this->orders = new OrderRepository();
        $this->radius = new RadiusService();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getOwnStore(int $userId): ?array
    {
        $store = $this->merchants->findByUserId($userId);
        if ($store === null) {
            return null;
        }
        return $this->enrichStore($store, null, null);
    }

    /**
     * @return array<string, mixed>
     */
    public function requireOwnStore(int $userId): array
    {
        $store = $this->merchants->findByUserId($userId);
        if ($store === null) {
            throw new AppException('Anda belum mendaftarkan toko. Silakan lengkapi profil toko terlebih dahulu.', 404);
        }
        return $store;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function createOrUpdateStore(int $userId, array $input): array
    {
        $namaToko = Validator::str($input['nama_toko'] ?? '');
        $alamatToko = Validator::str($input['alamat_toko'] ?? '');
        $kontak = Validator::str($input['kontak'] ?? '');
        $lat = $input['latitude'] ?? null;
        $lng = $input['longitude'] ?? null;
        $statusToko = strtolower(Validator::str($input['status_toko'] ?? 'buka'));

        $errors = [];
        if (mb_strlen($namaToko) < 3) {
            $errors['nama_toko'] = 'Nama toko minimal 3 karakter.';
        }
        if (mb_strlen($alamatToko) < 5) {
            $errors['alamat_toko'] = 'Alamat toko minimal 5 karakter.';
        }
        if ($kontak === '' || !Validator::isValidPhone($kontak)) {
            $errors['kontak'] = 'Kontak toko tidak valid.';
        }
        if (!Validator::isValidCoord($lat, $lng)) {
            $errors['lokasi'] = 'Koordinat latitude dan longitude wajib diisi dengan benar.';
        }
        if (!in_array($statusToko, self::VALID_STATUSES, true)) {
            $errors['status_toko'] = 'Status toko harus buka atau tutup.';
        }
        Validator::throwIfErrors($errors);

        $fLat = (float)$lat;
        $fLng = (float)$lng;
        $dist = $this->radius->distanceFromCampusKm($fLat, $fLng);
        $maxRadius = $this->radius->getCampusConfig()['radius_km'];
        if ($dist > $maxRadius) {
            throw new AppException(
                "Lokasi toko berada {$dist} km dari kampus (maksimal {$maxRadius} km sesuai aturan TelMe).",
                422,
                ['lokasi' => "Di luar radius {$maxRadius} km dari kampus."]
            );
        }

        $existing = $this->merchants->findByUserId($userId);
        if ($existing === null) {
            $penjualId = $this->merchants->create($userId, $namaToko, $alamatToko, $kontak, $fLat, $fLng, $statusToko);
        } else {
            $penjualId = (int)$existing['penjual_id'];
            if ($existing['status_toko'] === 'nonaktif') {
                $statusToko = 'nonaktif';
            }
            $this->merchants->update($penjualId, $namaToko, $alamatToko, $kontak, $fLat, $fLng, $statusToko);
        }

        $updated = $this->merchants->findById($penjualId);
        return $this->enrichStore($updated ?? [], null, null);
    }

    /**
     * @param array<string, mixed>|null $file
     * @return array<string, mixed>
     */
    public function uploadStorePhoto(int $userId, ?array $file): array
    {
        $store = $this->requireOwnStore($userId);
        $path = FileUploadHelper::saveImage($file, 'stores');
        $this->merchants->updatePhoto((int)$store['penjual_id'], $path);
        $updated = $this->merchants->findById((int)$store['penjual_id']);
        return $this->enrichStore($updated ?? [], null, null);
    }

    /**
     * FR-10: Daftar restoran dalam radius 2 km dari kampus.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listWithinRadius(?string $search = null, ?float $userLat = null, ?float $userLng = null): array
    {
        $rows = $this->merchants->listOpen($search);
        $maxRadius = $this->radius->getCampusConfig()['radius_km'];
        $result = [];

        foreach ($rows as $row) {
            $distCampus = $this->radius->distanceFromCampusKm((float)$row['latitude'], (float)$row['longitude']);
            if ($distCampus > $maxRadius) {
                continue;
            }
            $result[] = $this->enrichStore($row, $userLat, $userLng);
        }

        usort($result, static fn (array $a, array $b): int => $a['jarak_km'] <=> $b['jarak_km']);
        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function getRestaurantDetail(int $penjualId, ?float $userLat = null, ?float $userLng = null): array
    {
        $store = $this->merchants->findById($penjualId);
        if ($store === null || $store['status_toko'] === 'nonaktif') {
            throw new AppException('Restoran tidak ditemukan.', 404);
        }

        $maxRadius = $this->radius->getCampusConfig()['radius_km'];
        $distCampus = $this->radius->distanceFromCampusKm((float)$store['latitude'], (float)$store['longitude']);
        if ($distCampus > $maxRadius) {
            throw new AppException('Restoran berada di luar jangkauan radius 2 km dari kampus.', 403);
        }

        $data = $this->enrichStore($store, $userLat, $userLng);
        $menuRows = $this->menus->listPublic(null, null, $penjualId);
        $data['menus'] = array_map(static function (array $m): array {
            return [
                'menu_id' => (int)$m['menu_id'],
                'penjual_id' => (int)$m['penjual_id'],
                'nama_menu' => (string)$m['nama_menu'],
                'deskripsi' => $m['deskripsi'],
                'harga' => round((float)$m['harga'], 2),
                'kategori' => (string)$m['kategori'],
                'stok' => (int)$m['stok'],
                'foto_menu' => $m['foto_menu'],
                'aktif' => (bool)$m['aktif'],
                'tersedia' => (bool)$m['aktif'] && (int)$m['stok'] > 0,
            ];
        }, $menuRows);

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDashboard(int $userId): array
    {
        $store = $this->merchants->findByUserId($userId);
        if ($store === null) {
            return [
                'has_store' => false,
                'toko' => null,
                'statistik' => null,
            ];
        }

        $penjualId = (int)$store['penjual_id'];
        $stats = $this->orders->getMerchantStats($penjualId);
        $menus = $this->menus->listByMerchant($penjualId);

        return [
            'has_store' => true,
            'toko' => $this->enrichStore($store, null, null),
            'statistik' => [
                'total_menu' => count($menus),
                'total_pesanan' => (int)($stats['total_pesanan'] ?? 0),
                'menunggu_konfirmasi' => (int)($stats['menunggu_konfirmasi'] ?? 0),
                'dalam_proses' => (int)($stats['dalam_proses'] ?? 0),
                'selesai' => (int)($stats['selesai'] ?? 0),
                'total_pendapatan' => round((float)($stats['total_pendapatan'] ?? 0), 2),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function enrichStore(array $row, ?float $userLat, ?float $userLng): array
    {
        $lat = (float)$row['latitude'];
        $lng = (float)$row['longitude'];
        $distCampus = $this->radius->distanceFromCampusKm($lat, $lng);
        $distUser = $this->radius->distanceFromReferenceKm($lat, $lng, $userLat, $userLng);

        return [
            'penjual_id' => (int)$row['penjual_id'],
            'user_id' => (int)$row['user_id'],
            'nama_toko' => (string)$row['nama_toko'],
            'alamat_toko' => (string)$row['alamat_toko'],
            'kontak' => (string)$row['kontak'],
            'foto_toko' => $row['foto_toko'] ?? null,
            'latitude' => $lat,
            'longitude' => $lng,
            'status_toko' => (string)$row['status_toko'],
            'jarak_kampus_km' => $distCampus,
            'jarak_km' => $distUser,
            'rating_rata_rata' => round((float)($row['rating_rata_rata'] ?? 0), 2),
            'jumlah_ulasan' => (int)($row['jumlah_ulasan'] ?? 0),
        ];
    }
}
