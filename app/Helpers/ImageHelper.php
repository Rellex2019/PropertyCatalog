<?php

namespace App\Helpers;

class ImageHelper
{
    public static function getImageUrl(string $path): string
    {
        return self::normalize($path) ?? '';
    }

    public static function getStorageUrl(string $path): string
    {
        return '/storage/'.ltrim($path, '/');
    }

    public static function normalize(?string $path): ?string
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        if (preg_match('#^https?://[^/]+(?=/storage/)#i', $path)) {
            return preg_replace('#^https?://[^/]+(?=/storage/)#i', '', $path) ?? $path;
        }

        if (preg_match('#^/storage/(https?://.+)$#i', $path, $m)) {
            return $m[1];
        }

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        if (str_starts_with($path, '/')) {
            return $path;
        }

        return self::getStorageUrl($path);
    }

    public static function storagePath(?string $path): ?string
    {
        $normalized = self::normalize($path);

        if (! $normalized || preg_match('#^https?://#i', $normalized)) {
            return null;
        }

        if (str_starts_with($normalized, '/storage/')) {
            return ltrim(substr($normalized, 9), '/');
        }

        return null;
    }
}
