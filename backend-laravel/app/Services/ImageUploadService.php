<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ImageUploadService
{
    public const MAX_WIDTH = 1200;
    public const QUALITY = 80;

    /**
     * Resize (maks lebar 1200px) & kompres (kualitas 80% WebP/JPEG) gambar soal/opsi,
     * lalu simpan sebagai path relatif di storage/app/public/questions/.
     */
    public function storeQuestionImage(UploadedFile $file, string $directory = 'questions'): string
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            throw new RuntimeException('File gambar tidak ditemukan.');
        }

        return $this->storeQuestionImageFromPath($realPath, $directory);
    }

    public function storeQuestionImageFromBinary(string $binary, string $directory = 'questions'): string
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'cbt_img_');
        if ($tmpPath === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk gambar.');
        }

        try {
            file_put_contents($tmpPath, $binary);

            return $this->storeQuestionImageFromPath($tmpPath, $directory);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function storeQuestionImageFromPath(string $realPath, string $directory = 'questions'): string
    {
        if (! is_file($realPath)) {
            throw new RuntimeException('File gambar tidak ditemukan.');
        }

        $info = @getimagesize($realPath);
        if (! $info) {
            throw new RuntimeException('File bukan gambar yang valid.');
        }

        [$origWidth, $origHeight, $imageType] = $info;

        $source = match ($imageType) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($realPath),
            IMAGETYPE_PNG => @imagecreatefrompng($realPath),
            IMAGETYPE_GIF => @imagecreatefromgif($realPath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($realPath) : false,
            default => false,
        };

        if (! $source) {
            throw new RuntimeException('Format gambar tidak didukung oleh PHP GD.');
        }

        $targetWidth = $origWidth;
        $targetHeight = $origHeight;

        if ($origWidth > self::MAX_WIDTH) {
            $ratio = self::MAX_WIDTH / $origWidth;
            $targetWidth = self::MAX_WIDTH;
            $targetHeight = max(1, (int) round($origHeight * $ratio));
        }

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);

        // Preserve transparency for PNG/WebP or fill white for JPEG fallback
        $supportsWebp = function_exists('imagewebp');
        if ($supportsWebp) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
            imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);
        } else {
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $white);
        }

        imagecopyresampled(
            $canvas,
            $source,
            0,
            0,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $origWidth,
            $origHeight
        );

        ob_start();
        if ($supportsWebp) {
            imagewebp($canvas, null, self::QUALITY);
            $extension = 'webp';
        } else {
            imagejpeg($canvas, null, self::QUALITY);
            $extension = 'jpg';
        }
        $binary = ob_get_clean();

        imagedestroy($source);
        imagedestroy($canvas);

        $relativePath = trim($directory, '/') . '/soal_' . now()->format('Ymd_His') . '_' . Str::lower(Str::random(8)) . '.' . $extension;
        Storage::disk('public')->put($relativePath, (string) $binary);

        return $relativePath;
    }

    /**
     * Bangun URL penuh secara dinamis mengikuti host request (localhost / 10.0.2.2 / IP LAN).
     */
    public static function toDynamicUrl(?string $relativePath, ?string $baseHost = null): ?string
    {
        if (! $relativePath) {
            return null;
        }

        if (Str::startsWith($relativePath, ['http://', 'https://'])) {
            return $relativePath;
        }

        $host = $baseHost ?: request()->getSchemeAndHttpHost();

        return rtrim($host, '/') . '/storage/' . ltrim($relativePath, '/');
    }
}
