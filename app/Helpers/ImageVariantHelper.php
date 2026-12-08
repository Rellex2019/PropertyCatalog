<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Storage;

class ImageVariantHelper
{
    private const THUMBNAIL_WIDTH = 640;

    private const THUMBNAIL_HEIGHT = 480;

    private const PREVIEW_WIDTH = 1400;

    private const MAIN_MAX_WIDTH = 2000;

    private const QUALITY = 82;

    private const MAIN_QUALITY = 90;

    private const SKIP_OPTIMIZE_BYTES = 358400; // 350KB

    /**
     * Process an already-stored image: create thumbnail/preview from original source,
     * then optimize the main image only when needed. Original is deleted only after
     * a successful optimized replacement.
     */
    public static function processStoredImage(?string $image): array
    {
        $path = ImageHelper::storagePath($image);

        if (! $path || ! Storage::disk('public')->exists($path)) {
            return ['image' => $path ?: $image, 'thumbnail' => null, 'preview' => null];
        }

        $fullPath = Storage::disk('public')->path($path);
        $contents = @file_get_contents($fullPath);
        $source = $contents === false ? false : @imagecreatefromstring($contents);

        if ($source === false) {
            return ['image' => $path, 'thumbnail' => null, 'preview' => null];
        }

        $directory = trim(dirname($path), './');
        $name = pathinfo($path, PATHINFO_FILENAME);

        $thumbnail = self::save(
            self::cover($source, self::THUMBNAIL_WIDTH, self::THUMBNAIL_HEIGHT),
            $directory.'/thumbnails/'.$name.'.webp',
            self::QUALITY,
        );

        $preview = self::save(
            self::fitWidth($source, self::PREVIEW_WIDTH),
            $directory.'/previews/'.$name.'.webp',
            self::QUALITY,
        );

        $mainPath = $path;
        if (! self::shouldSkipOptimize($path, $source)) {
            $mainImage = self::fitWidth($source, self::MAIN_MAX_WIDTH);
            $newPath = $directory.'/'.$name.'.webp';
            $savedMain = self::save($mainImage, $newPath, self::MAIN_QUALITY);

            if ($savedMain) {
                $mainPath = $savedMain;
                if ($savedMain !== $path) {
                    Storage::disk('public')->delete($path);
                }
            }
        }

        imagedestroy($source);

        return [
            'image' => $mainPath,
            'thumbnail' => $thumbnail,
            'preview' => $preview,
        ];
    }

    private static function shouldSkipOptimize(string $path, $source): bool
    {
        $extension = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
        $width = imagesx($source);
        $size = (int) (Storage::disk('public')->size($path) ?? 0);

        // Already WebP within max width: re-encoding would add avoidable quality loss.
        if ($extension === 'webp' && $width <= self::MAIN_MAX_WIDTH) {
            return true;
        }

        // Already small and within dimensions: keep original bytes.
        if ($width <= self::MAIN_MAX_WIDTH && $size > 0 && $size <= self::SKIP_OPTIMIZE_BYTES) {
            return true;
        }

        return false;
    }

    public static function generate(?string $image): array
    {
        $result = self::processStoredImage($image);
        return [
            'thumbnail' => $result['thumbnail'],
            'preview' => $result['preview'],
        ];
    }

    public static function optimize(?string $image, int $maxWidth = self::MAIN_MAX_WIDTH, int $quality = self::MAIN_QUALITY): ?string
    {
        $result = self::processStoredImage($image);
        return is_string($result['image'] ?? null) ? $result['image'] : $image;
    }

    public static function delete(?string $thumbnail, ?string $preview): void
    {
        foreach ([$thumbnail, $preview] as $image) {
            $path = ImageHelper::storagePath($image);

            if ($path) {
                Storage::disk('public')->delete($path);
            }
        }
    }

    public static function deleteAll(?string $image, ?string $thumbnail, ?string $preview): void
    {
        foreach ([$image, $thumbnail, $preview] as $item) {
            $path = ImageHelper::storagePath($item);
            if ($path) {
                Storage::disk('public')->delete($path);
            }
        }
    }

    private static function cover($source, int $width, int $height)
    {
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);

        $scale = max($width / $sourceWidth, $height / $sourceHeight);
        $resizedWidth = max(1, (int) round($sourceWidth * $scale));
        $resizedHeight = max(1, (int) round($sourceHeight * $scale));

        $resized = self::canvas($resizedWidth, $resizedHeight);

        imagecopyresampled(
            $resized,
            $source,
            0,
            0,
            0,
            0,
            $resizedWidth,
            $resizedHeight,
            $sourceWidth,
            $sourceHeight,
        );

        $canvas = self::canvas($width, $height);

        imagecopy(
            $canvas,
            $resized,
            0,
            0,
            (int) (($resizedWidth - $width) / 2),
            (int) (($resizedHeight - $height) / 2),
            $width,
            $height,
        );

        imagedestroy($resized);

        return $canvas;
    }

    private static function fitWidth($source, int $width)
    {
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);

        $scale = min(1, $width / $sourceWidth);
        $targetWidth = max(1, (int) round($sourceWidth * $scale));
        $targetHeight = max(1, (int) round($sourceHeight * $scale));

        $canvas = self::canvas($targetWidth, $targetHeight);

        imagecopyresampled(
            $canvas,
            $source,
            0,
            0,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $sourceWidth,
            $sourceHeight,
        );

        return $canvas;
    }

    private static function canvas(int $width, int $height)
    {
        $canvas = imagecreatetruecolor($width, $height);

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);

        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $width, $height, $transparent);
        imagealphablending($canvas, true);

        return $canvas;
    }

    private static function save($image, string $path, int $quality = self::QUALITY): ?string
    {
        if (! $image) {
            return null;
        }

        if (! function_exists('imagewebp')) {
            imagedestroy($image);

            return null;
        }

        ob_start();
        $saved = imagewebp($image, null, $quality);
        $contents = ob_get_clean();
        imagedestroy($image);

        if (! $saved || $contents === false) {
            return null;
        }

        return Storage::disk('public')->put($path, $contents) ? $path : null;
    }
}
