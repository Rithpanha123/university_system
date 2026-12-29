<?php

namespace App\Services\InvoiceDesigner;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

/**
 * Stores the pictures uploaded in the Invoice Designer (logo, QR, signature,
 * stamp, custom images). Files live under storage/app/private/invoice-designer
 * (never in public/) and are inlined as data URIs by the renderer, so the live
 * preview, Print and the PDF always carry the exact same image.
 */
class InvoiceMediaStore
{
    public const FILE_PATTERN = '/^[a-f0-9]{16}\.(png|jpe?g|webp)$/';

    public function directory(): string
    {
        return storage_path('app/private/invoice-designer');
    }

    /**
     * Validates and stores an uploaded image. Returns null when the file is
     * not a real PNG/JPEG/WebP image (extension and content are both checked
     * through the image header, so a renamed .php/.svg can never pass).
     *
     * @return array{file: string, mime: string, size: int}|null
     */
    public function store(UploadedFile $file): ?array
    {
        $info = @getimagesize($file->getRealPath());
        $type = is_array($info) ? ($info[2] ?? null) : null;

        $extension = match ($type) {
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_WEBP => 'webp',
            default => null,
        };

        if ($extension === null) {
            return null;
        }

        File::ensureDirectoryExists($this->directory());

        $id = bin2hex(random_bytes(8)).'.'.$extension;
        $target = $this->directory().DIRECTORY_SEPARATOR.$id;

        if (! @copy($file->getRealPath(), $target)) {
            return null;
        }

        return [
            'file' => $id,
            'mime' => (string) ($info['mime'] ?? 'image/'.$extension),
            'size' => (int) (@filesize($target) ?: 0),
        ];
    }

    public function path(?string $fileId): ?string
    {
        if (! is_string($fileId) || ! preg_match(self::FILE_PATTERN, $fileId)) {
            return null;
        }

        $path = $this->directory().DIRECTORY_SEPARATOR.$fileId;

        return is_file($path) ? $path : null;
    }

    public function exists(?string $fileId): bool
    {
        return $this->path($fileId) !== null;
    }

    public function mime(?string $fileId): string
    {
        $path = $this->path($fileId);

        if ($path === null) {
            return 'application/octet-stream';
        }

        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };
    }

    /**
     * Inline image (data URI) used by the preview / Print / PDF.
     */
    public function dataUri(?string $fileId): ?string
    {
        $path = $this->path($fileId);

        if ($path === null) {
            return null;
        }

        $binary = @file_get_contents($path);

        if (! is_string($binary) || $binary === '') {
            return null;
        }

        return 'data:'.$this->mime($fileId).';base64,'.base64_encode($binary);
    }

    public function delete(?string $fileId): void
    {
        $path = $this->path($fileId);

        if ($path !== null) {
            @unlink($path);
        }
    }
}
