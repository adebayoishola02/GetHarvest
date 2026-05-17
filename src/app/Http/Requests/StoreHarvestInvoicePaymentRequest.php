<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreHarvestInvoicePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_uuid'    => ['required', 'string'],
            'invoice_uuid'    => ['required', 'string'],
            'amount'          => ['required', 'numeric', 'min:0.01'],
            'paid_at'         => ['required', 'date'],
            'payment_gateway' => ['nullable', 'string'],
            'notes'           => ['nullable', 'string'],
        ];
    }
}
