<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Ramsey\Uuid\Uuid;

class HarvestProjectTaskAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'company_uuid',
        'created_by_uuid',
        'account_uuid',
        'harvest_assignment_id',
        'harvest_project_id',
        'harvest_task_id',
        'billable',
        'hourly_rate',
        'estimate',
        'is_active',
        'raw_data',
    ];

    protected $casts = [
        'billable'     => 'boolean',
        'hourly_rate'  => 'decimal:2',
        'estimate'     => 'decimal:2',
        'is_active'    => 'boolean',
        'raw_data'     => 'array',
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
