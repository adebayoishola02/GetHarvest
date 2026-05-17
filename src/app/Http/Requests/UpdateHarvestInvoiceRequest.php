<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateHarvestInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subject'    => ['nullable', 'string'],
            'due_date'   => ['nullable', 'date'],
            'notes'      => ['nullable', 'string'],

            // Line Items - Optional (if provided, replaces all line items)
            'line_items'     => ['nullable', 'array'],
            'line_items.*.id'          => ['nullable', 'integer'],           // Replce old item when id is provided
            'line_items.*.kind'        => ['required', 'string', 'in:service,product'],
            'line_items.*.description' => ['required', 'string', 'max:255'],
            'line_items.*.quantity'    => ['required', 'numeric', 'min:0.01'],
            'line_items.*.unit_price'  => ['required', 'numeric', 'min:0'],
            'line_items.*.tax'         => ['nullable', 'numeric', 'min:0'],
            'line_items.*.tax2'        => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'line_items.*.description.required' => 'Each line item must have a description.',
            'line_items.*.quantity.min'  => 'Quantity must be greater than 0.',
            'line_items.*.unit_price.min' => 'Unit price must be greater than or equal to 0.',
        ];
    }
}
