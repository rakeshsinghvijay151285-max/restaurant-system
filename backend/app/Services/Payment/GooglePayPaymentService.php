<?php

namespace App\Services\Payment;

/**
 * Google Pay Payment Service
 *
 * Google Pay can be integrated via:
 * 1) Stripe's Payment Request API (Stripe handles GPay)
 * 2) Direct Google Pay API with a payment processor
 *
 * This service provides a placeholder for custom Google Pay merchant integration.
 * For simplicity, we recommend using Stripe with Payment Request for GPay on web.
 */
class GooglePayPaymentService
{
    /**
     * Get Google Pay payment parameters for frontend (e.g. merchant info, allowed card networks).
     *
     * @return array{environment: string, merchant_id: string, merchant_name: string}
     */
    public function getConfig(): array
    {
        return [
            'environment' => config('services.google_pay.environment', 'TEST'),
            'merchant_id' => config('services.google_pay.merchant_id', ''),
            'merchant_name' => config('app.name'),
        ];
    }

    /**
     * Process Google Pay token from frontend (decrypt and validate with your processor).
     * If using Stripe, frontend would use Stripe's paymentRequest with GPay and we only handle Stripe response.
     *
     * @param  array  $token  Token from GPay response
     * @return array{success: bool, transaction_id?: string, error?: string}
     */
    public function processToken(array $token): array
    {
        // Placeholder: integrate with your payment processor that supports Google Pay.
        return [
            'success' => false,
            'error' => 'Google Pay server-side processing not configured. Use Stripe Payment Request for GPay.',
        ];
    }
}
