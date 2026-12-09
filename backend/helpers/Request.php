<?php

declare(strict_types=1);

namespace TelMe\Helpers;

final class Request
{
    private string $method;
    private string $path;
    /** @var array<string, mixed> */
    private array $query;
    /** @var array<string, mixed> */
    private array $body;
    /** @var array<string, string> */
    private array $headers;
    /** @var array<string, string> */
    private array $params = [];
    /** @var array<string, mixed>|null */
    private ?array $authUser = null;
    private ?string $rawToken = null;

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        // Strip base path if deployed in subdirectory (e.g., /telme/public)
        $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        if ($scriptDir !== '' && $scriptDir !== '/' && str_starts_with($path, $scriptDir)) {
            $path = substr($path, strlen($scriptDir)) ?: '/';
        }

        $this->path = '/' . trim($path, '/');
        if ($this->path !== '/') {
            $this->path = rtrim($this->path, '/');
        }

        $this->query = $_GET;
        $this->headers = $this->parseHeaders();
        $this->body = $this->parseBody();
    }

    /**
     * @return array<string, string>
     */
    private function parseHeaders(): array
    {
        $headers = [];
        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $k => $v) {
                $headers[strtolower((string)$k)] = (string)$v;
            }
        }
        foreach ($_SERVER as $k => $v) {
            if (str_starts_with($k, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($k, 5)));
                $headers[$name] = (string)$v;
            }
        }
        if (!isset($headers['authorization']) && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $headers['authorization'] = (string)$_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }
        return $headers;
    }

    /**
     * @return array<string, mixed>
     */
    private function parseBody(): array
    {
        $contentType = $this->headers['content-type'] ?? '';
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            if ($raw === false || trim($raw) === '') {
                return [];
            }
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                throw new AppException('Format JSON tidak valid.', 400);
            }
            return $decoded;
        }
        return $_POST;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function body(): array
    {
        return $this->body;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $default;
    }

    public function header(string $key, ?string $default = null): ?string
    {
        return $this->headers[strtolower($key)] ?? $default;
    }

    public function bearerToken(): ?string
    {
        $auth = $this->header('authorization');
        if ($auth === null) {
            return null;
        }
        if (preg_match('/^Bearer\s+(\S+)$/i', trim($auth), $m)) {
            return $m[1];
        }
        return null;
    }

    /**
     * @param array<string, string> $params
     */
    public function setParams(array $params): void
    {
        $this->params = $params;
    }

    public function param(string $key, ?string $default = null): ?string
    {
        return $this->params[$key] ?? $default;
    }

    public function paramInt(string $key): int
    {
        $val = $this->param($key);
        if ($val === null || !ctype_digit($val) || (int)$val <= 0) {
            throw new AppException("Parameter {$key} tidak valid.", 400);
        }
        return (int)$val;
    }

    /**
     * @param array<string, mixed> $user
     */
    public function setAuthUser(array $user, string $rawToken): void
    {
        $this->authUser = $user;
        $this->rawToken = $rawToken;
    }

    /**
     * @return array<string, mixed>
     */
    public function user(): array
    {
        if ($this->authUser === null) {
            throw new AppException('Autentikasi diperlukan.', 401);
        }
        return $this->authUser;
    }

    public function userId(): int
    {
        return (int)$this->user()['user_id'];
    }

    public function userRole(): string
    {
        return (string)$this->user()['role'];
    }

    public function rawToken(): ?string
    {
        return $this->rawToken;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function file(string $key): ?array
    {
        return $_FILES[$key] ?? null;
    }
}
