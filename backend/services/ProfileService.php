<?php

declare(strict_types=1);

namespace TelMe\Services;

use TelMe\Helpers\AppException;
use TelMe\Helpers\FileUploadHelper;
use TelMe\Helpers\Validator;
use TelMe\Models\Pengguna;
use TelMe\Repositories\CourierRepository;
use TelMe\Repositories\MerchantRepository;
use TelMe\Repositories\UserRepository;

final class ProfileService
{
    private UserRepository $users;
    private MerchantRepository $merchants;
    private CourierRepository $couriers;

    public function __construct()
    {
        $this->users = new UserRepository();
        $this->merchants = new MerchantRepository();
        $this->couriers = new CourierRepository();
    }

    /**
     * @return array<string, mixed>
     */
    public function getProfile(int $userId): array
    {
        $row = $this->users->findById($userId);
        if ($row === null) {
            throw new AppException('Pengguna tidak ditemukan.', 404);
        }

        $data = Pengguna::fromRow($row)->toArray();
        if ($row['role'] === 'penjual') {
            $data['toko'] = $this->merchants->findByUserId($userId);
        } elseif ($row['role'] === 'kurir') {
            $data['kurir'] = $this->couriers->findByUserId($userId);
        }
        return $data;
    }

    /**
     * FR-03: Mengubah nama, alamat, nomor telepon, email.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function updateProfile(int $userId, array $input): array
    {
        $existing = $this->users->findById($userId);
        if ($existing === null) {
            throw new AppException('Pengguna tidak ditemukan.', 404);
        }

        $nama = array_key_exists('nama', $input) ? Validator::str($input['nama']) : (string)$existing['nama'];
        $alamat = array_key_exists('alamat', $input) ? Validator::str($input['alamat']) : (string)($existing['alamat'] ?? '');
        $noTelepon = array_key_exists('no_telepon', $input) ? Validator::str($input['no_telepon']) : (string)($existing['no_telepon'] ?? '');
        $email = array_key_exists('email', $input) ? strtolower(Validator::str($input['email'])) : (string)$existing['email'];

        $errors = [];
        if (mb_strlen($nama) < 2) {
            $errors['nama'] = 'Nama terlalu pendek (minimal 2 karakter).';
        }
        if ($email === '' || !Validator::isValidEmail($email)) {
            $errors['email'] = 'Format email tidak valid.';
        }
        if ($noTelepon !== '' && !Validator::isValidPhone($noTelepon)) {
            $errors['no_telepon'] = 'Nomor telepon tidak valid.';
        }
        Validator::throwIfErrors($errors);

        if ($email !== $existing['email'] && $this->users->existsByEmail($email, $userId)) {
            throw new AppException('Email sudah digunakan akun lain.', 409, ['email' => 'Email sudah terdaftar.']);
        }

        $this->users->updateProfile(
            $userId,
            $nama,
            $alamat !== '' ? $alamat : null,
            $noTelepon !== '' ? $noTelepon : null,
            $email
        );

        return $this->getProfile($userId);
    }

    /**
     * @param array<string, mixed>|null $file
     * @return array<string, mixed>
     */
    public function uploadPhoto(int $userId, ?array $file): array
    {
        $photoUrl = FileUploadHelper::saveImage($file, 'profiles');
        $this->users->updatePhoto($userId, $photoUrl);
        return $this->getProfile($userId);
    }
}
