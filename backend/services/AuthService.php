<?php

declare(strict_types=1);

namespace TelMe\Services;

use DateTimeImmutable;
use PDO;
use TelMe\Config\Database;
use TelMe\Config\Env;
use TelMe\Helpers\AppException;
use TelMe\Helpers\Validator;
use TelMe\Models\Pengguna;
use TelMe\Repositories\CartRepository;
use TelMe\Repositories\CourierRepository;
use TelMe\Repositories\MerchantRepository;
use TelMe\Repositories\TokenRepository;
use TelMe\Repositories\UserRepository;
use Throwable;

final class AuthService
{
    private const PUBLIC_ROLES = ['pengguna', 'penjual', 'kurir'];
    private const ALL_ROLES = ['pengguna', 'penjual', 'kurir', 'admin'];

    private PDO $db;
    private UserRepository $users;
    private TokenRepository $tokens;
    private CourierRepository $couriers;
    private CartRepository $carts;
    private MerchantRepository $merchants;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
        $this->users = new UserRepository($this->db);
        $this->tokens = new TokenRepository($this->db);
        $this->couriers = new CourierRepository($this->db);
        $this->carts = new CartRepository($this->db);
        $this->merchants = new MerchantRepository($this->db);
    }

    /**
     * FR-01: Registrasi pengguna baru (role pengguna, penjual, kurir).
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function register(array $input): array
    {
        $username = Validator::str($input['username'] ?? '');
        $email = strtolower(Validator::str($input['email'] ?? ''));
        $password = (string)($input['password'] ?? '');
        $confirm = (string)($input['confirm_password'] ?? $input['confirmPassword'] ?? '');
        $nama = Validator::str($input['nama'] ?? '');
        $alamat = Validator::str($input['alamat'] ?? '');
        $noTelepon = Validator::str($input['no_telepon'] ?? '');
        $role = strtolower(Validator::str($input['role'] ?? 'pengguna'));

        $errors = [];
        if ($username === '') {
            $errors['username'] = 'Username wajib diisi.';
        } elseif (!Validator::isValidUsername($username)) {
            $errors['username'] = 'Username harus 3-30 karakter (huruf, angka, _, ., -).';
        }

        if ($email === '' || !Validator::isValidEmail($email)) {
            $errors['email'] = 'Format email tidak valid.';
        }

        if (strlen($password) < 8) {
            $errors['password'] = 'Password yang dibuat terlalu pendek (minimal 8 karakter).';
        } elseif ($confirm !== '' && $password !== $confirm) {
            $errors['confirm_password'] = 'Konfirmasi password tidak cocok.';
        }

        if ($nama === '') {
            $nama = $username;
        } elseif (mb_strlen($nama) < 2) {
            $errors['nama'] = 'Nama terlalu pendek (minimal 2 karakter).';
        }

        if ($noTelepon !== '' && !Validator::isValidPhone($noTelepon)) {
            $errors['no_telepon'] = 'Nomor telepon tidak valid.';
        }

        if (!in_array($role, self::PUBLIC_ROLES, true)) {
            $errors['role'] = 'Role harus pengguna, penjual, atau kurir.';
        }

        Validator::throwIfErrors($errors);

        if ($this->users->existsByUsername($username)) {
            throw new AppException('Username sudah ada.', 409, ['username' => 'Username sudah digunakan.']);
        }
        if ($this->users->existsByEmail($email)) {
            throw new AppException('Email sudah digunakan.', 409, ['email' => 'Email sudah terdaftar.']);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $this->db->beginTransaction();
        try {
            $userId = $this->users->create(
                $username,
                $email,
                $hash,
                $nama,
                $alamat !== '' ? $alamat : null,
                $noTelepon !== '' ? $noTelepon : null,
                $role
            );

            if ($role === 'pengguna') {
                $this->carts->getOrCreateCartId($userId);
            } elseif ($role === 'kurir') {
                $this->couriers->createForUser($userId);
            }

            $tokenData = $this->issueToken($userId);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        $row = $this->users->findById($userId);
        return [
            'token' => $tokenData['token'],
            'expires_at' => $tokenData['expires_at'],
            'user' => Pengguna::fromRow($row ?? [])->toArray(),
            'has_store' => false,
        ];
    }

    /**
     * FR-02: Login menggunakan username/email, password, dan role.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function login(array $input): array
    {
        $identifier = Validator::str($input['username'] ?? $input['email'] ?? $input['login'] ?? '');
        $password = (string)($input['password'] ?? '');
        $role = strtolower(Validator::str($input['role'] ?? ''));

        $errors = [];
        if ($identifier === '') {
            $errors['username'] = 'Username atau email wajib diisi.';
        }
        if ($password === '') {
            $errors['password'] = 'Password wajib diisi.';
        }
        if ($role !== '' && !in_array($role, self::ALL_ROLES, true)) {
            $errors['role'] = 'Role tidak valid.';
        }
        Validator::throwIfErrors($errors);

        $userRow = $this->users->findByUsernameOrEmail($identifier);
        if ($userRow === null || !password_verify($password, (string)$userRow['password_hash'])) {
            throw new AppException('Username/email, password, atau role tidak sesuai.', 401);
        }

        if ($role !== '' && $userRow['role'] !== $role) {
            throw new AppException('Username/email, password, atau role tidak sesuai.', 401);
        }

        $userId = (int)$userRow['user_id'];
        $tokenData = $this->issueToken($userId);

        $hasStore = false;
        $penjualId = null;
        if ($userRow['role'] === 'penjual') {
            $store = $this->merchants->findByUserId($userId);
            if ($store !== null) {
                $hasStore = true;
                $penjualId = (int)$store['penjual_id'];
            }
        }

        $kurirId = null;
        if ($userRow['role'] === 'kurir') {
            $kurir = $this->couriers->findByUserId($userId);
            if ($kurir === null) {
                $kurirId = $this->couriers->createForUser($userId);
            } else {
                $kurirId = (int)$kurir['kurir_id'];
            }
        }

        return [
            'token' => $tokenData['token'],
            'expires_at' => $tokenData['expires_at'],
            'user' => Pengguna::fromRow($userRow)->toArray(),
            'has_store' => $hasStore,
            'penjual_id' => $penjualId,
            'kurir_id' => $kurirId,
        ];
    }

    /**
     * FR-11: Logout dengan mencabut token aktif.
     */
    public function logout(string $rawToken): void
    {
        $this->tokens->revoke(hash('sha256', $rawToken));
    }

    /**
     * @return array{token: string, expires_at: string}
     */
    private function issueToken(int $userId): array
    {
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $ttlHours = max(1, Env::getInt('TOKEN_TTL_HOURS', 168));
        $expiresAt = (new DateTimeImmutable("+{$ttlHours} hours"))->format('Y-m-d H:i:s');

        $this->tokens->create($userId, $tokenHash, $expiresAt);

        return ['token' => $rawToken, 'expires_at' => $expiresAt];
    }
}
