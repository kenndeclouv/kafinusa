<?php

namespace App\Traits;

use Illuminate\Support\Facades\Cache;

trait BustsDashboardCache
{
    public static function bust(): void
    {
        Cache::put('dashboard_cache_version', time());
    }

    protected static function bootBustsDashboardCache()
    {
        static::saved(function ($model) {
            static::bust();
        });

        static::deleted(function ($model) {
            static::bust();
        });
    }
}
