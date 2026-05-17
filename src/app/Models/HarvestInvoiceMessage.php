<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Ramsey\Uuid\Uuid;

class HarvestInvoiceMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'company_uuid',
        'account_uuid',
        'harvest_message_id',
        'harvest_invoice_id',
        'subject',
        'body',
        'send_me_a_copy',
        'created_at',
        'raw_data',
    ];

    protected $casts = [
        'send_me_a_copy' => 'boolean',
        'raw_data'       => 'array',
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
}
