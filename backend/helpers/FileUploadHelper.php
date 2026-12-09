<?php

declare(strict_types=1);

namespace TelMe\Helpers;

use finfo;

final class FileUploadHelper
{
    private const MAX_BYTES = 2_097_152; // 2 MB
    /** @var array<string, string> */
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Validate and store an uploaded image under backend/uploads/{subdir}/.
     * Returns relative URL path (e.g. /uploads/profiles/abc123.jpg).
     *
     * @param array<string, mixed>|null $file
     */
    public static function saveImage(?array $file, string $subdir): string
    {
        if ($file === null || !isset($file['error'])) {
            throw new AppException('File gambar wajib diunggah.', 422, ['file' => 'File tidak ditemukan']);
        }

        $err = (int)$file['error'];
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            throw new AppException('Ukuran Gambar terlalu besar (maksimal 2 MB).', 422, ['file' => 'Ukuran gambar terlalu besar']);
        }
        if ($err !== UPLOAD_ERR_OK) {
            throw new AppException('Gagal mengunggah gambar.', 400);
        }

        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw new AppException('Ukuran Gambar terlalu besar (maksimal 2 MB).', 422, ['file' => 'Maksimal 2 MB']);
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            throw new AppException('File sementara tidak ditemukan.', 400);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($tmpPath);
        if (!isset(self::ALLOWED_MIMES[$mime])) {
            throw new AppException('Format gambar harus JPG, PNG, atau WEBP.', 422, ['file' => 'Format tidak didukung']);
        }

        $safeSubdir = preg_replace('/[^a-z0-9_-]/i', '', $subdir) ?: 'misc';
        $targetDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $safeSubdir;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new AppException('Gagal menyiapkan direktori unggahan.', 500);
        }

        $ext = self::ALLOWED_MIMES[$mime];
        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $dest = $targetDir . DIRECTORY_SEPARATOR . $filename;

        $moved = is_uploaded_file($tmpPath) ? move_uploaded_file($tmpPath, $dest) : rename($tmpPath, $dest);
        if (!$moved) {
            throw new AppException('Gagal menyimpan file gambar.', 500);
        }

        return '/uploads/' . $safeSubdir . '/' . $filename;
    }
}
