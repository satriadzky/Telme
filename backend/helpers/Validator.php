<?php

declare(strict_types=1);

namespace TelMe\Helpers;

final class Validator
{
    public static function str(mixed $val): string
    {
        return is_scalar($val) ? trim((string)$val) : '';
    }

    /**
     * @param array<string, string> $errors
     */
    public static function throwIfErrors(array $errors, string $message = 'Validasi input gagal.'): void
    {
        if ($errors !== []) {
            throw new AppException($message, 422, $errors);
        }
    }

    public static function isValidEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function isValidUsername(string $username): bool
    {
        return preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $username) === 1;
    }

    public static function isValidPhone(string $phone): bool
    {
        return preg_match('/^[0-9+\-\s]{8,20}$/', $phone) === 1;
    }

    public static function isValidCoord(mixed $lat, mixed $lng): bool
    {
        if (!is_numeric($lat) || !is_numeric($lng)) {
            return false;
        }
        $fLat = (float)$lat;
        $fLng = (float)$lng;
        return $fLat >= -90.0 && $fLat <= 90.0 && $fLng >= -180.0 && $fLng <= 180.0;
    }
}
