<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Ramsey\Uuid\Uuid;

class HarvestInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'company_uuid',
        'created_by_uuid',
        'account_uuid',
        'harvest_invoice_id',
        'harvest_client_id',
        'invoice_number',
        'subject',
        'status',                    // draft, open, paid, unpaid, etc.
        'issue_date',
        'due_date',
        'amount',
        'tax_amount',
        'total_amount',
        'currency',
        'notes',
        'raw_data',
    ];

    protected $casts = [
        'issue_date'   => 'date',
        'due_date'     => 'date',
        'amount'       => 'decimal:2',
        'tax_amount'   => 'decimal:2',
        'total_amount' => 'decimal:2',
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
