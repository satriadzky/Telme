<?php

declare(strict_types=1);

namespace TelMe\Controllers;

use TelMe\Helpers\Request;
use TelMe\Helpers\Response;
use TelMe\Services\AuthService;

final class AuthController
{
    private AuthService $auth;

    public function __construct()
    {
        $this->auth = new AuthService();
    }

    public function register(Request $request): void
    {
        $data = $this->auth->register($request->body());
        Response::created('Registrasi berhasil.', $data);
    }

    public function login(Request $request): void
    {
        $data = $this->auth->login($request->body());
        Response::success('Login berhasil.', $data);
    }

    public function logout(Request $request): void
    {
        $token = $request->rawToken();
        if ($token !== null) {
            $this->auth->logout($token);
        }
        Response::success('Berhasil keluar dari akun.');
    }
}
