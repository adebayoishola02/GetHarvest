<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Ramsey\Uuid\Uuid;

class HarvestAccounts extends Model
{
    /** @use HasFactory<\Database\Factories\HarvestAccountsFactory> */
    use HasFactory;

    protected $table = 'harvest_accounts';

    protected $fillable = [
        'uuid',
        'company_uuid',
        'created_by_uuid',
        'harvest_user_id',
        'harvest_email',
        'harvest_account_id',     // Important for API calls
        'access_token',
        'refresh_token',
        'token_expires_at',
        'is_active',
    ];

    protected $casts = [
        'access_token'     => 'encrypted',
        'refresh_token'    => 'encrypted',
        'token_expires_at' => 'datetime',
        'is_active'        => 'boolean',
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
