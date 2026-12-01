<?php

declare(strict_types=1);

namespace App\Helper;

use finfo;

class FileHelper
{
    /**
     * @param array<string, mixed> $fileEntry
     * @param array<string, string> $allowedMimes
     * @return array{ok: bool, error?: string, filename?: string, full_path?: string, bytes?: string, mime?: string}
     */
    public static function saveUploadedImage(
        array $fileEntry,
        string $targetDir,
        string $filePrefix = 'img',
        int $maxBytes = 2097152,
        array $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ]
    ): array {
        $errorCode = (int) ($fileEntry['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => self::uploadErrorMessage($errorCode)];
        }

        $tmpPath = (string) ($fileEntry['tmp_name'] ?? '');
        $size = (int) ($fileEntry['size'] ?? 0);

        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Invalid uploaded file source.'];
        }

        if ($size <= 0 || $size > $maxBytes) {
            $maxMb = round($maxBytes / (1024 * 1024), 1);
            return ['ok' => false, 'error' => "File size must be {$maxMb} MB or smaller."];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);

        if (!isset($allowedMimes[$mime])) {
            return ['ok' => false, 'error' => 'Only JPG, PNG, and WEBP images are allowed.'];
        }

        $bytes = file_get_contents($tmpPath);
        if ($bytes === false) {
            return ['ok' => false, 'error' => 'Unable to read uploaded file.'];
        }

        if (!is_dir($targetDir) && !@mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            return ['ok' => false, 'error' => 'Upload directory could not be created.'];
        }

        $ext = $allowedMimes[$mime];
        $safePrefix = preg_replace('/[^A-Za-z0-9_-]/', '', $filePrefix) ?: 'file';
        $filename = $safePrefix . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $destination = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmpPath, $destination)) {
            return ['ok' => false, 'error' => 'Failed to move uploaded file to destination.'];
        }

        return [
            'ok'        => true,
            'filename'  => $filename,
            'full_path' => $destination,
            'bytes'     => $bytes,
            'mime'      => $mime,
        ];
    }

    /**
     * @param array<string, mixed> $fileEntry
     * @param array<string, string> $allowedMimes
     * @return array{ok: bool, error?: string, bytes?: string, mime?: string}
     */
    public static function readUploadedBlob(
        array $fileEntry,
        int $maxBytes = 2097152,
        array $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ]
    ): array {
        $errorCode = (int) ($fileEntry['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => self::uploadErrorMessage($errorCode)];
        }

        $tmpPath = (string) ($fileEntry['tmp_name'] ?? '');
        $size = (int) ($fileEntry['size'] ?? 0);

        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Invalid uploaded file source.'];
        }

        if ($size <= 0 || $size > $maxBytes) {
            $maxMb = round($maxBytes / (1024 * 1024), 1);
            return ['ok' => false, 'error' => "File size must be {$maxMb} MB or smaller."];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);

        if (!isset($allowedMimes[$mime])) {
            return ['ok' => false, 'error' => 'Only JPG, PNG, and WEBP images are allowed.'];
        }

        $bytes = file_get_contents($tmpPath);
        if ($bytes === false) {
            return ['ok' => false, 'error' => 'Unable to read uploaded file.'];
        }

        return [
            'ok'    => true,
            'bytes' => $bytes,
            'mime'  => $mime,
        ];
    }

    public static function deleteIfExists(string $baseDir, ?string $filename): void
    {
        $cleanName = basename((string) ($filename ?? ''));
        if ($cleanName === '' || $cleanName === '.' || $cleanName === '..') {
            return;
        }

        $realBase = realpath($baseDir);
        $realFile = realpath(rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR . $cleanName);
        if ($realBase && $realFile && str_starts_with($realFile, $realBase . DIRECTORY_SEPARATOR) && is_file($realFile)) {
            @unlink($realFile);
        }
    }

    private static function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Uploaded file exceeds maximum allowed size.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE => 'Please choose a file to upload.',
            default => 'File upload failed.',
        };
    }
}
