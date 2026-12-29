<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class CatalogueCache
{
    public const TTL_SECONDS = 300;

    public const KEYS = [
        'api.v1.settings',
        'api.v1.categories',
        'api.v1.bootstrap',
        'api.v1.testimonials',
        'api.v1.sitemap',
    ];

    public static function flush(): void
    {
        foreach (self::KEYS as $key) {
            Cache::forget($key);
        }
    }
}
