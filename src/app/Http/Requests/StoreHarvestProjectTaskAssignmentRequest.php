<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreHarvestProjectTaskAssignmentRequest extends FormRequest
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
            'billable'       => ['nullable', 'boolean'],
            'hourly_rate'    => ['nullable', 'numeric', 'min:0'],
            'budget'       => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
