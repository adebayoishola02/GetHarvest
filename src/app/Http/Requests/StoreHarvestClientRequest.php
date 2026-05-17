<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreHarvestClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_uuid' => ['required', 'string'],
            'name'         => ['required', 'string', 'max:255'],
            'address'      => ['nullable', 'string'],
            'currency'     => ['nullable', 'string'],
            'is_active'    => ['boolean'],
        ];
    }
}
