<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Ramsey\Uuid\Uuid;

class HarvestTimeEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'company_uuid',
        'created_by_uuid',
        'account_uuid',
        'harvest_time_entry_id',
        'harvest_project_id',
        'harvest_task_id',
        'harvest_user_id',
        'harvest_client_id',
        'spent_date',
        'hours',
        'notes',
        'billable',
        'is_billed',
        'is_closed',
        'raw_data',
    ];

    protected $casts = [
        'spent_date' => 'date',
        'hours'      => 'decimal:2',
        'billable'   => 'boolean',
        'is_billed'  => 'boolean',
        'is_closed'  => 'boolean',
        'raw_data'   => 'array',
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
