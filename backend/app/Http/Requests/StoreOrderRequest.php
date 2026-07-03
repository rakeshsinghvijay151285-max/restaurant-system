<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Store Order Request
 *
 * Validates order creation: items, quantities, order type, delivery address when delivery.
 */
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'restaurant_id' => ['required', 'integer', 'exists:restaurants,id'],
            'order_type' => ['required', 'in:dine_in,takeaway,delivery'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'items.*.notes' => ['nullable', 'string', 'max:200'],
            'delivery_address' => ['nullable', 'string', 'max:500'],
        ];

        if ($this->input('order_type') === 'delivery') {
            $rules['delivery_address'] = ['required', 'string', 'max:500'];
        }

        return $rules;
    }
}
