<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListHarvestProjectTaskAssignmentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_uuid'   => ['required', 'string'],
            'project_uuid'   => ['required', 'string'],   // Local project UUID
            'is_active'      => ['nullable', 'boolean'],
            'page'           => ['nullable', 'integer', 'min:1'],
            'per_page'       => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
