<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListHarvestTimeEntriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_uuid'   => ['required', 'string',],
            'project_id'     => ['nullable', 'integer'],
            'task_id'        => ['nullable', 'integer'],
            'client_id'      => ['nullable', 'integer'],
            'user_id'        => ['nullable', 'integer'],
            'from'           => ['nullable', 'date'],
            'to'             => ['nullable', 'date'],
            'is_billed'      => ['nullable', 'boolean'],
            'is_closed'      => ['nullable', 'boolean'],
            'page'           => ['nullable', 'integer', 'min:1'],
            'per_page'       => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
