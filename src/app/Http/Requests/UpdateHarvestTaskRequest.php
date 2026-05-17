<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateHarvestTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'                 => ['required', 'string', 'max:255'],
            'billable_by_default'  => ['nullable', 'boolean'],
            'default_hourly_rate'  => ['nullable', 'numeric', 'min:0'],
            'is_default'           => ['nullable', 'boolean'],
            'is_active'            => ['nullable', 'boolean'],
        ];
    }
}
