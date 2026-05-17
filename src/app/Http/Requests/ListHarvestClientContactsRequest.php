<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListHarvestClientContactsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_uuid'   => ['required', 'string',],

            // Harvest API supported filters
            'client_id'      => ['nullable', 'integer'],
            'is_active'      => ['nullable', 'boolean'],
            'updated_since'  => ['nullable', 'date'],

            // Pagination
            'page'           => ['nullable', 'integer', 'min:1'],
            'per_page'       => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
