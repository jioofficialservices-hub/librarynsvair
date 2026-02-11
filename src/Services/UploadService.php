<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class UploadService
{
    public function __construct(private array $config)
    {
    }

    public function save(array $file, string $type): string
    {
        $isPdf = $type === 'pdf';
        $max = ($isPdf ? $this->config['upload_max_mb'] : $this->config['cover_max_mb']) * 1024 * 1024;

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Upload failed.');
        }

        if (($file['size'] ?? 0) > $max) {
            throw new RuntimeException('File too large for plan limits.');
        }

        $mime = mime_content_type($file['tmp_name']);
        $allow = $isPdf ? ['application/pdf'] : ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($mime, $allow, true)) {
            throw new RuntimeException('Invalid file type.');
        }

        $ext = $isPdf ? 'pdf' : pathinfo($file['name'], PATHINFO_EXTENSION);
        $name = bin2hex(random_bytes(16)) . '.' . strtolower($ext);
        $dir = __DIR__ . '/../../storage/uploads/' . ($isPdf ? 'pdf' : 'covers') . '/';

        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Unable to prepare upload folder.');
        }

        $target = $dir . $name;
        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new RuntimeException('Unable to save file.');
        }

        return 'storage/uploads/' . ($isPdf ? 'pdf/' : 'covers/') . $name;
    }
}
