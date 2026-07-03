<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Initiate Payment Request
 *
 * Validates payment initiation: amount, currency, gateway (stripe, paytm, google_pay),
 * and optional order_id or booking_id.
 */
class InitiatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['nullable', 'string', 'size:3'],
            'gateway' => ['required', 'in:stripe,paytm,google_pay'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
            'return_url' => ['nullable', 'url'],
            'cancel_url' => ['nullable', 'url'],
        ];
    }
}
