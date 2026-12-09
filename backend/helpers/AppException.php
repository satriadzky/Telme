<?php

declare(strict_types=1);

namespace TelMe\Helpers;

use RuntimeException;

final class AppException extends RuntimeException
{
    private int $statusCode;
    /** @var array<string, string>|null */
    private ?array $errors;

    /**
     * @param array<string, string>|null $errors
     */
    public function __construct(string $message, int $statusCode = 400, ?array $errors = null)
    {
        parent::__construct($message, $statusCode);
        $this->statusCode = $statusCode;
        $this->errors = $errors;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * @return array<string, string>|null
     */
    public function getErrors(): ?array
    {
        return $this->errors;
    }
}
