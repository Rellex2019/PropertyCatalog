<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Storage;

class ImageVariantHelper
{
    private const THUMBNAIL_WIDTH = 640;

    private const THUMBNAIL_HEIGHT = 480;

    private const PREVIEW_WIDTH = 1400;

    private const QUALITY = 80;

    public static function generate(?string $image): array
    {
        $path = ImageHelper::storagePath($image);

        if (! $path || ! Storage::disk('public')->exists($path)) {
            return ['thumbnail' => null, 'preview' => null];
        }

        $contents = file_get_contents(Storage::disk('public')->path($path));
        $source = $contents === false ? false : @imagecreatefromstring($contents);

        if ($source === false) {
            return ['thumbnail' => null, 'preview' => null];
        }

        $directory = trim(dirname($path), './');
        $name = pathinfo($path, PATHINFO_FILENAME);

        $thumbnail = self::save(
            self::cover($source, self::THUMBNAIL_WIDTH, self::THUMBNAIL_HEIGHT),
            $directory.'/thumbnails/'.$name.'.webp',
        );

        $preview = self::save(
            self::fitWidth($source, self::PREVIEW_WIDTH),
            $directory.'/previews/'.$name.'.webp',
        );

        imagedestroy($source);

        return [
            'thumbnail' => $thumbnail,
            'preview' => $preview,
        ];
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

    private static function save($image, string $path): ?string
    {
        if (! $image) {
            return null;
        }

        if (! function_exists('imagewebp')) {
            imagedestroy($image);

            return null;
        }

        ob_start();
        $saved = imagewebp($image, null, self::QUALITY);
        $contents = ob_get_clean();
        imagedestroy($image);

        if (! $saved || $contents === false) {
            return null;
        }

        return Storage::disk('public')->put($path, $contents) ? $path : null;
    }
}
