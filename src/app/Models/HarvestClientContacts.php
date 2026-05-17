<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Ramsey\Uuid\Uuid;

class HarvestClientContacts extends Model
{
    /** @use HasFactory<\Database\Factories\HarvestClientContactsFactory> */
    use HasFactory;

    protected $fillable = [
        'uuid',
        'company_uuid',
        'created_by_uuid',
        'account_uuid',
        'harvest_contact_id',
        'harvest_client_id',     // Foreign key to HarvestClient
        'client_uuid',           // Optional: link to local client model
        'first_name',
        'last_name',
        'email',
        'phone_office',
        'phone_mobile',
        'fax',
        'title',
        'is_active',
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
