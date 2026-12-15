<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OverridePriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('override price') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'reason' => is_string($this->input('reason')) ? trim($this->input('reason')) : $this->input('reason'),
        ]);
    }

    public function rules(): array
    {
        return [
            'type' => ['nullable', 'in:product,bundle'],
            'product_id' => ['required_unless:type,bundle', 'nullable', 'integer', 'exists:products,id'],
            'bundle_id' => ['required_if:type,bundle', 'nullable', 'integer', 'exists:pc_bundles,id'],
            'new_unit_price' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'current_unit_price' => ['nullable', 'numeric', 'gt:0'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'new_unit_price.required' => 'Enter the new unit price.',
            'new_unit_price.gt' => 'New unit price must be greater than 0.',
            'reason.required' => 'Override reason is required.',
            'reason.min' => 'Override reason must be at least 5 characters.',
            'reason.max' => 'Override reason cannot exceed 255 characters.',
        ];
    }
}
