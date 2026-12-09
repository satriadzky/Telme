<?php

declare(strict_types=1);

namespace TelMe\Helpers;

final class Response
{
    /**
     * @param mixed $data
     */
    public static function json(bool $success, string $message, mixed $data = null, int $status = 200, ?array $errors = null): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');

        $payload = [
            'success' => $success,
            'message' => $message,
        ];

        if ($data !== null) {
            $payload['data'] = $data;
        }
        if ($errors !== null && $errors !== []) {
            $payload['errors'] = $errors;
        }

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function success(string $message = 'Berhasil', mixed $data = null, int $status = 200): void
    {
        self::json(true, $message, $data, $status);
    }

    public static function created(string $message = 'Data berhasil dibuat', mixed $data = null): void
    {
        self::json(true, $message, $data, 201);
    }

    /**
     * @param array<string, string>|null $errors
     */
    public static function error(string $message, int $status = 400, ?array $errors = null): void
    {
        self::json(false, $message, null, $status, $errors);
    }
}
