<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateHarvestProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'                    => ['nullable', 'string', 'max:255'],
            'code'                    => ['nullable', 'string', 'max:255'],
            'is_active'               => ['nullable', 'boolean'],
            'is_billable'             => ['nullable', 'boolean'],
            'bill_by'                 => ['nullable', 'string', 'in:Project,Tasks,People,None'],
            'hourly_rate'             => ['nullable', 'numeric', 'min:0'],
            'budget'                  => ['nullable', 'numeric', 'min:0'],
            'budget_by'               => ['nullable', 'string'],
            'notify_when_over_budget' => ['nullable', 'boolean'],
            'notes'                   => ['nullable', 'string'],
        ];
    }
}
