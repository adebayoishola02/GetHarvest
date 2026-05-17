<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Ramsey\Uuid\Uuid;

class HarvestTasks extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'company_uuid',
        'created_by_uuid',
        'account_uuid',
        'harvest_task_id',
        'name',
        'billable_by_default',
        'default_hourly_rate',
        'is_default',
        'is_active',
        'raw_data',
    ];

    protected $casts = [
        'billable_by_default' => 'boolean',
        'default_hourly_rate' => 'decimal:2',
        'is_default'          => 'boolean',
        'is_active'           => 'boolean',
        'raw_data'            => 'array',
    ];

    public static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = Uuid::uuid4()->toString();
            }
        });
    }

    public function getRouteKeyName()
    {
        return 'uuid';
    }
}
