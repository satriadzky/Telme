<?php

declare(strict_types=1);

use TelMe\Config\Env;
use TelMe\Helpers\AppException;
use TelMe\Helpers\Request;
use TelMe\Helpers\Response;
use TelMe\Helpers\Router;

require_once dirname(__DIR__) . '/config/env.php';
require_once dirname(__DIR__) . '/config/autoload.php';

Env::load(dirname(__DIR__) . '/.env');

// Serve uploaded image files safely when using PHP built-in server
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (str_starts_with($uriPath, '/uploads/')) {
    $uploadsRoot = realpath(dirname(__DIR__) . '/uploads');
    $candidate = realpath(dirname(__DIR__) . $uriPath);
    if ($uploadsRoot !== false && $candidate !== false && str_starts_with($candidate, $uploadsRoot) && is_file($candidate)) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($candidate);
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string)filesize($candidate));
        readfile($candidate);
        exit;
    }
    Response::error('File tidak ditemukan.', 404);
    exit;
}

// CORS headers
$origin = Env::get('CORS_ALLOWED_ORIGIN', '*') ?? '*';
header("Access-Control-Allow-Origin: {$origin}");
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, Accept');

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

try {
    $request = new Request();
    $router = new Router();
    $registerRoutes = require dirname(__DIR__) . '/routes/api.php';
    $registerRoutes($router);
    $router->dispatch($request);
} catch (AppException $e) {
    Response::error($e->getMessage(), $e->getStatusCode(), $e->getErrors());
} catch (Throwable $e) {
    $msg = Env::getBool('APP_DEBUG', false)
        ? 'Kesalahan internal server: ' . $e->getMessage()
        : 'Terjadi kesalahan internal pada server.';
    Response::error($msg, 500);
}
