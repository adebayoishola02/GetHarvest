<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateHarvestTimeEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'spent_date' => ['nullable', 'date'],
            'hours'      => ['nullable', 'numeric', 'min:0.01'],
            'notes'      => ['nullable', 'string'],
            'billable'   => ['nullable', 'boolean'],
        ];
    }
}
