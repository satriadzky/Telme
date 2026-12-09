<?php

declare(strict_types=1);

namespace TelMe\Middleware;

use TelMe\Helpers\AppException;
use TelMe\Helpers\Request;

final class RoleMiddleware
{
    /**
     * @param array<int, string> $allowedRoles
     */
    public static function allow(array $allowedRoles): callable
    {
        return static function (Request $request) use ($allowedRoles): void {
            $role = $request->userRole();
            if (!in_array($role, $allowedRoles, true)) {
                throw new AppException('Anda tidak memiliki hak akses untuk fitur ini.', 403);
            }
        };
    }
}
