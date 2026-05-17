<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Ramsey\Uuid\Uuid;

class HarvestClients extends Model
{
    /** @use HasFactory<\Database\Factories\HarvestClientsFactory> */
    use HasFactory;

    protected $fillable = [
        'uuid',
        'company_uuid',
        'created_by_uuid',
        'account_uuid',           // Your connected Harvest account
        'harvest_client_id',      // Harvest's integer ID
        'name',
        'is_active',
        'currency',
        'details',
        'address',
        'phone',
        'fax',
        'website',
        'raw_data',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'raw_data'  => 'array',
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
