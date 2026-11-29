<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
use finfo;
use RuntimeException;

/**
 * Validates uploaded images and stores them as re-encoded WebP files.
 *
 * Files are written outside public/ under UPLOAD_PATH. Only the random file
 * name is stored in the database; the original name is never used.
 */
final class ImageService
{
    public const MAX_FILES = 3;
    public const MAX_BYTES = 5 * 1024 * 1024;

    private const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp'];
    private const WEBP_QUALITY = 82;

    /**
     * Turns the $_FILES['images'] structure into a list of files.
     * Entries without a file (UPLOAD_ERR_NO_FILE) are skipped.
     *
     * @param array<string, mixed> $files
     * @return array<int, array{tmp_name: string, error: int, size: int}>
     */
    public static function normalize(array $files): array
    {
        $names = $files['name'] ?? null;

        if ($names === null) {
            return [];
        }

        // A single file input without [] in the name produces a flat array.
        if (!is_array($names)) {
            $files = [
                'name'     => [$files['name'] ?? ''],
                'tmp_name' => [$files['tmp_name'] ?? ''],
                'error'    => [$files['error'] ?? UPLOAD_ERR_NO_FILE],
                'size'     => [$files['size'] ?? 0],
            ];
        }

        $normalized = [];
        foreach ($files['name'] as $index => $name) {
            $error = (int) ($files['error'][$index] ?? UPLOAD_ERR_NO_FILE);
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $normalized[] = [
                'tmp_name' => (string) ($files['tmp_name'][$index] ?? ''),
                'error'    => $error,
                'size'     => (int) ($files['size'][$index] ?? 0),
            ];
        }

        return $normalized;
    }

    /**
     * Checks all files before anything is written to disk.
     *
     * @param array<int, array{tmp_name: string, error: int, size: int}> $files
     * @return array<int, string> human-readable error messages
     */
    public function validate(array $files): array
    {
        $errors = [];

        if (count($files) > self::MAX_FILES) {
            $errors[] = 'You can attach at most 3 images.';
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);

        foreach ($files as $file) {
            if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
                $errors[] = 'Each image must be 5 MB or smaller.';
                continue;
            }

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'One of the images could not be uploaded. Please try again.';
                continue;
            }

            if ($file['size'] <= 0 || $file['size'] > self::MAX_BYTES) {
                $errors[] = 'Each image must be 5 MB or smaller.';
                continue;
            }

            if (!is_uploaded_file($file['tmp_name'])) {
                $errors[] = 'One of the images could not be uploaded. Please try again.';
                continue;
            }

            $mime = $finfo->file($file['tmp_name']);
            if (!in_array($mime, self::ALLOWED_MIME, true)) {
                $errors[] = 'Only JPEG, PNG, and WebP images are accepted.';
                continue;
            }

            $info = @getimagesize($file['tmp_name']);
            if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                $errors[] = 'One of the images is not a valid image.';
            }
        }

        return array_values(array_unique($errors));
    }

    /**
     * Re-encodes and writes every image as WebP. On failure, files already
     * written in this call are deleted and the exception is re-thrown.
     *
     * @param array<int, array{tmp_name: string, error: int, size: int}> $files
     * @return array<int, array{file_path: string, mime: string, width: int, height: int}>
     */
    public function storeAll(array $files): array
    {
        $stored = [];

        try {
            foreach ($files as $file) {
                $stored[] = $this->store($file);
            }
        } catch (\Throwable $e) {
            $this->delete(array_column($stored, 'file_path'));
            throw $e;
        }

        return $stored;
    }

    /**
     * Re-encodes one upload with GD and saves it as WebP under a random name.
     *
     * Decoding and encoding again keeps only the pixels, so EXIF data (also GPS)
     * and anything hidden in the file are dropped (FR-ATT-04, FR-ATT-05).
     *
     * @param array{tmp_name: string, error: int, size: int} $file
     * @return array{file_path: string, mime: string, width: int, height: int}
     */
    private function store(array $file): array
    {
        $contents = file_get_contents($file['tmp_name']);
        $image = $contents === false ? false : @imagecreatefromstring($contents);

        if ($image === false) {
            throw new RuntimeException('The image could not be processed.');
        }

        $width = imagesx($image);
        $height = imagesy($image);

        // Keep transparency when the source image has it.
        if (!imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);

        $fileName = bin2hex(random_bytes(16)) . '.webp';
        $target = $this->uploadDir() . '/' . $fileName;

        $saved = imagewebp($image, $target, self::WEBP_QUALITY);

        if (!$saved) {
            if (is_file($target)) {
                @unlink($target);
            }
            throw new RuntimeException('The image could not be saved.');
        }

        return [
            'file_path' => $fileName,
            'mime'      => 'image/webp',
            'width'     => $width,
            'height'    => $height,
        ];
    }

    /**
     * Deletes stored files. Only base names are used, so a value from the
     * database cannot point outside the uploads directory.
     *
     * @param array<int, string> $filePaths
     */
    public function delete(array $filePaths): void
    {
        $dir = $this->uploadDir();

        foreach ($filePaths as $filePath) {
            $fullPath = $dir . '/' . basename($filePath);
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
    }

    /** Returns the absolute path of a stored file. */
    public function path(string $filePath): string
    {
        return $this->uploadDir() . '/' . basename($filePath);
    }

    /** Resolves UPLOAD_PATH, creating the directory when it does not exist. */
    private function uploadDir(): string
    {
        $configured = Env::get('UPLOAD_PATH', 'uploads') ?? 'uploads';
        $dir = str_starts_with($configured, '/')
            ? $configured
            : dirname(__DIR__, 2) . '/' . $configured;

        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new RuntimeException('The uploads directory could not be created.');
        }

        return rtrim($dir, '/');
    }
}
