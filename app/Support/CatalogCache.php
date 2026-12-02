<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class CatalogCache
{
    public const HOME_KEY = 'home:payload';

    public const CATALOG_INDEX_KEY = 'catalog:index:payload';

    public const SITEMAP_KEY = 'sitemap:xml';

    public const SEARCH_VERSION_KEY = 'catalog:search:version';

    public const HOME_TTL = 300;

    public const CATALOG_INDEX_TTL = 300;

    public const SITEMAP_TTL = 3600;

    public const SHOW_TTL = 300;

    public const SEARCH_TTL = 60;

    public static function propertyShowKey(string $slug): string
    {
        return 'property:show:'.$slug;
    }

    public static function searchKey(array $params): string
    {
        ksort($params);
        $version = (int) Cache::get(self::SEARCH_VERSION_KEY, 1);

        return 'catalog:search:v'.$version.':'.md5(json_encode($params));
    }

    public static function forgetProperty(?string $slug = null): void
    {
        Cache::forget(self::HOME_KEY);
        Cache::forget(self::CATALOG_INDEX_KEY);
        Cache::forget(self::SITEMAP_KEY);

        if ($slug) {
            Cache::forget(self::propertyShowKey($slug));
        }

        self::bumpSearchVersion();
    }

    public static function bumpSearchVersion(): void
    {
        if (! Cache::add(self::SEARCH_VERSION_KEY, 2)) {
            Cache::increment(self::SEARCH_VERSION_KEY);
        }
    }
}
