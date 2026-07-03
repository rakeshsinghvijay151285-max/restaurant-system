<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Store Booking Request
 *
 * Laravel Form Request for validation when creating a booking (online or offline).
 * Ensures restaurant exists, date/time are valid, guest count and tables are provided.
 */
class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'restaurant_id' => ['required', 'integer', 'exists:restaurants,id'],
            'booking_type' => ['required', 'in:online,offline'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:50'],
            'restaurant_table_ids' => ['required', 'array'],
            'restaurant_table_ids.*' => ['integer', 'exists:restaurant_tables,id'],
            'special_requests' => ['nullable', 'string', 'max:500'],
            'source' => ['nullable', 'string', 'in:web,app,walk_in'],
        ];
    }

    public function messages(): array
    {
        return [
            'restaurant_id.exists' => 'The selected restaurant does not exist.',
            'restaurant_table_ids.required' => 'Please select at least one table.',
        ];
    }
}
