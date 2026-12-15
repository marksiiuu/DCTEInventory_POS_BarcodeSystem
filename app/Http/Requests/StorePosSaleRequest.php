<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePosSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        foreach ((array) $this->input('items', []) as $item) {
            if (is_array($item) && array_key_exists('override_unit_price', $item) && $item['override_unit_price'] !== null && $item['override_unit_price'] !== '') {
                return $user->can('override price');
            }
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $items = collect($this->input('items', []))->map(function ($item) {
            if (! is_array($item)) {
                return $item;
            }

            if (array_key_exists('override_unit_price', $item) && $item['override_unit_price'] === '') {
                $item['override_unit_price'] = null;
            }

            if (array_key_exists('override_reason', $item) && is_string($item['override_reason'])) {
                $trimmed = trim($item['override_reason']);
                $item['override_reason'] = $trimmed === '' ? null : $trimmed;
            }

            return $item;
        })->all();

        $this->merge([
            'items' => $items,
        ]);
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['nullable', 'string', 'max:120'],
            'payment_method' => ['required', 'in:cash,gcash,card,bank_transfer'],
            'amount_paid' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.type' => ['nullable', 'in:product,bundle'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.bundle_id' => ['nullable', 'integer', 'exists:pc_bundles,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'items.*.override_unit_price' => ['nullable', 'numeric', 'gt:0', 'max:99999999.99'],
            'items.*.override_reason' => ['nullable', 'string', 'min:5', 'max:255', 'required_with:items.*.override_unit_price'],
            'items.*.warranty_days' => ['nullable', 'integer', 'min:1', 'max:36500'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.*.unit_price.numeric' => 'Each item price must be a valid number.',
            'items.*.unit_price.min' => 'An item price cannot be negative.',
            'items.*.unit_price.max' => 'An item price is too large.',
            'items.*.override_unit_price.gt' => 'Overridden unit price must be greater than 0.',
            'items.*.override_reason.required_with' => 'Override reason is required when overriding a price.',
            'items.*.override_reason.min' => 'Override reason must be at least 5 characters.',
            'items.*.override_reason.max' => 'Override reason cannot exceed 255 characters.',
            'items.*.warranty_days.integer' => 'Warranty days must be a whole number.',
            'items.*.warranty_days.min' => 'Warranty days must be at least 1 day.',
        ];
    }
}
