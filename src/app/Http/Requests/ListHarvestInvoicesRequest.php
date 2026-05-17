<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListHarvestInvoicesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_uuid'   => ['required', 'string'],
            'client_id'      => ['nullable', 'integer'],
            'status'         => ['nullable', 'string'],
            'from'           => ['nullable', 'date'],
            'to'             => ['nullable', 'date'],
            'page'           => ['nullable', 'integer', 'min:1'],
            'per_page'       => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
