<?php

namespace App\Services;

final class ImageOptimizer
{
    public const MAX_DIMENSION = 2560;

    public const JPEG_QUALITY = 86;

    public const WEBP_QUALITY = 86;

    /**
     * Optimizes an extracted image in place. The original is kept whenever
     * GD is unavailable, the format is unsupported, or optimization is larger.
     *
     * @return array{optimized: bool, original_bytes: int, final_bytes: int}
     */
    public function optimize(string $path): array
    {
        $originalBytes = is_file($path) ? (int) filesize($path) : 0;
        $fallback = [
            'optimized' => false,
            'original_bytes' => $originalBytes,
            'final_bytes' => $originalBytes,
        ];

        if ($originalBytes === 0 || ! extension_loaded('gd')) {
            return $fallback;
        }

        $info = @getimagesize($path);

        if (! is_array($info)) {
            return $fallback;
        }

        $type = (int) ($info[2] ?? 0);

        if (! in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return $fallback;
        }

        $source = $this->createImage($path, $type);

        if (! $source) {
            return $fallback;
        }

        $oriented = $type === IMAGETYPE_JPEG ? $this->applyExifOrientation($source, $path) : $source;
        $width = imagesx($oriented);
        $height = imagesy($oriented);
        $scale = min(1, self::MAX_DIMENSION / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $output = $oriented;

        if ($targetWidth !== $width || $targetHeight !== $height) {
            $output = imagecreatetruecolor($targetWidth, $targetHeight);
            $this->preserveTransparency($output, $type);
            imagecopyresampled($output, $oriented, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        }

        $temporary = $path.'.optimized';
        $written = $this->writeImage($output, $temporary, $type);

        unset($output, $oriented, $source);

        if (! $written || ! is_file($temporary)) {
            @unlink($temporary);

            return $fallback;
        }

        $optimizedBytes = (int) filesize($temporary);

        if ($optimizedBytes <= 0 || $optimizedBytes >= $originalBytes) {
            @unlink($temporary);

            return $fallback;
        }

        if (! @rename($temporary, $path)) {
            @unlink($temporary);

            return $fallback;
        }

        return [
            'optimized' => true,
            'original_bytes' => $originalBytes,
            'final_bytes' => $optimizedBytes,
        ];
    }

    private function createImage(string $path, int $type): \GdImage|false
    {
        return match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };
    }

    private function writeImage(\GdImage $image, string $path, int $type): bool
    {
        return match ($type) {
            IMAGETYPE_JPEG => imagejpeg($image, $path, self::JPEG_QUALITY),
            IMAGETYPE_PNG => imagepng($image, $path, 7),
            IMAGETYPE_WEBP => function_exists('imagewebp') && imagewebp($image, $path, self::WEBP_QUALITY),
            default => false,
        };
    }

    private function preserveTransparency(\GdImage $image, int $type): void
    {
        if (! in_array($type, [IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return;
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);
        $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);
        imagefilledrectangle($image, 0, 0, imagesx($image), imagesy($image), $transparent);
    }

    private function applyExifOrientation(\GdImage $image, string $path): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => false,
        };

        return $rotated instanceof \GdImage ? $rotated : $image;
    }
}
