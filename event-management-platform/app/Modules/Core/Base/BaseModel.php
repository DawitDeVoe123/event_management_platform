<?php

namespace App\Modules\Core\Base;

use Illuminate\Database\Eloquent\Model;
use App\Modules\Core\Traits\HasAuditLog;
use App\Modules\Core\Traits\HasCache;

abstract class BaseModel extends Model
{
    use HasAuditLog, HasCache;

    protected $guarded = ['id'];
    
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];
}