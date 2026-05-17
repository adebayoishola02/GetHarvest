<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreHarvestClientContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_uuid' => ['required', 'string'],
            'client_uuid'    => ['required', 'string'],
            'first_name'   => ['required', 'string', 'max:255'],
            'last_name'    => ['nullable', 'string', 'max:255'],
            'title'        => ['nullable', 'string'],
            'email'        => ['nullable', 'string'],
            'phone_office' => ['nullable', 'string'],
            'phone_mobile' => ['nullable', 'string'],
        ];
    }
}
