<?php

namespace App\Services\Tuition;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use RuntimeException;

/**
 * Renders a QR payload (KHQR string) to a PNG on the server, so the same image
 * can be shown on the cashier screen and uploaded to Telegram.
 */
class QrImageRenderer
{
    /**
     * @return string raw PNG bytes
     */
    public function png(string $payload, ?int $size = null): string
    {
        if (trim($payload) === '') {
            throw new RuntimeException('Cannot render an empty QR payload.');
        }

        // chillerlan "scale" = pixels per module. A KHQR string is ~150-190 chars,
        // which needs ~61-73 modules, so scale 8 gives a crisp 520-600px PNG.
        $scale = max(3, (int) ceil(($size ?? (int) config('tuition.qr.image_size', 640)) / 73));

        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => false,
            'eccLevel' => EccLevel::M,
            'scale' => $scale,
            'quietzoneSize' => 4,
            'addQuietzone' => true,
        ]);

        return (new QRCode($options))->render($payload);
    }

    public function dataUri(string $payload, ?int $size = null): string
    {
        return 'data:image/png;base64,'.base64_encode($this->png($payload, $size));
    }

    /**
     * Saves the PNG and returns the relative path (inside storage/app/private).
     */
    public function store(string $payload, string $relativePath): string
    {
        $path = storage_path('app/private/'.ltrim($relativePath, '/'));

        $directory = dirname($path);
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        file_put_contents($path, $this->png($payload));

        return ltrim($relativePath, '/');
    }

    public function absolutePath(?string $relativePath): ?string
    {
        if ($relativePath === null || trim($relativePath) === '') {
            return null;
        }

        return storage_path('app/private/'.ltrim($relativePath, '/'));
    }
}
