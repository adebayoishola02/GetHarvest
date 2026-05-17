<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreHarvestTimeEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_uuid'   => ['required', 'string'],
            'project_uuid'   => ['required', 'string'],
            'task_uuid'      => ['required', 'string'],
            'spent_date'     => ['required', 'date'],
            'hours'          => ['required', 'numeric', 'min:0.01'],
            'notes'          => ['nullable', 'string'],
            'billable'       => ['nullable', 'boolean'],
        ];
    }
}
