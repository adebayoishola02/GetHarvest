<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListHarvestInvoiceMessagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_uuid'  => ['required', 'string'],
            'invoice_uuid'  => ['required', 'string'],
        ];
    }
}
