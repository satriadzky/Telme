<?php

declare(strict_types=1);

namespace TelMe\Middleware;

use TelMe\Helpers\AppException;
use TelMe\Helpers\Request;
use TelMe\Repositories\TokenRepository;

final class AuthMiddleware
{
    public static function handle(): callable
    {
        return static function (Request $request): void {
            $rawToken = $request->bearerToken();
            if ($rawToken === null || $rawToken === '') {
                throw new AppException('Token autentikasi tidak ditemukan.', 401);
            }

            $tokenHash = hash('sha256', $rawToken);
            $repo = new TokenRepository();
            $user = $repo->findActiveUserByTokenHash($tokenHash);

            if ($user === null) {
                throw new AppException('Sesi tidak valid atau sudah berakhir. Silakan login kembali.', 401);
            }

            $request->setAuthUser($user, $rawToken);
        };
    }
}
