<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Ramsey\Uuid\Uuid;

class HarvestProject extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'company_uuid',
        'created_by_uuid',
        'account_uuid',
        'harvest_project_id',
        'harvest_client_id',
        'name',
        'code',
        'is_active',
        'is_billable',
        'bill_by',           // Project, Tasks, People, None
        'hourly_rate',
        'budget',
        'budget_by',
        'notify_when_over_budget',
        'notes',
        'raw_data',
    ];

    protected $casts = [
        'is_active'                => 'boolean',
        'is_billable'              => 'boolean',
        'hourly_rate'              => 'decimal:2',
        'budget'                   => 'decimal:2',
        'notify_when_over_budget'  => 'boolean',
        'raw_data'                 => 'array',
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
