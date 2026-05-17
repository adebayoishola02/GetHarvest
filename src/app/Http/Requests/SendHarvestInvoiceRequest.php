<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendHarvestInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'recipients' => ['required', 'array'],
            'recipients.*.email' => ['required', 'email'],
            'recipients.*.name'  => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'recipients.*.email.required' => 'Each recipient must have a valid email address.',
            'recipients.*.email.email'    => 'Please provide a valid email address.',
        ];
    }
}
