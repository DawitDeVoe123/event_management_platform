<?php

namespace App\Modules\Core\Traits;

use Illuminate\Support\Facades\Log;

trait HasAuditLog
{
    protected static function bootHasAuditLog()
    {
        static::created(function ($model) {
            Log::info(class_basename($model) . ' created', [
                'id' => $model->id,
                'user_id' => auth()->id() ?? 'system'
            ]);
        });

        static::updated(function ($model) {
            Log::info(class_basename($model) . ' updated', [
                'id' => $model->id,
                'changes' => $model->getChanges(),
                'user_id' => auth()->id() ?? 'system'
            ]);
        });

        static::deleted(function ($model) {
            Log::info(class_basename($model) . ' deleted', [
                'id' => $model->id,
                'user_id' => auth()->id() ?? 'system'
            ]);
        });
    }
}