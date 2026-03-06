<?php

namespace App\Modules\Core\Traits;

use Illuminate\Support\Facades\Cache;

trait HasCache
{
    public static function bootHasCache()
    {
        static::created(function ($model) {
            $model->clearCache();
        });

        static::updated(function ($model) {
            $model->clearCache();
        });

        static::deleted(function ($model) {
            $model->clearCache();
        });
    }

    protected function clearCache(): void
    {
        $key = strtolower(class_basename($this)) . '_list';
        Cache::forget($key);
    }
}