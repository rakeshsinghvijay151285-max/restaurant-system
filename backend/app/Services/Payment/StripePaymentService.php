<?php

namespace App\Services\Payment;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session as StripeSession;
use Stripe\StripeClient;

/**
 * Stripe Payment Service
 *
 * Handles Stripe payment: create checkout session, verify webhook, update payment status.
 * Uses STRIPE_KEY and STRIPE_SECRET from .env. Webhook secret for signature verification.
 */
class StripePaymentService
{
    protected StripeClient $stripe;

    public function __construct()
    {
        $this->stripe = new StripeClient(config('services.stripe.secret'));
    }

    /**
     * Create a Stripe Checkout Session for the given amount and return URL.
     *
     * @param  float  $amount  Amount in currency's smallest unit (e.g. paise for INR) or in major unit depending on Stripe account
     * @param  string  $currency  e.g. 'inr', 'usd'
     * @param  array  $metadata  order_id, booking_id, user_id for reference
     * @return array{url: string, session_id: string}
     */
    public function createCheckoutSession(float $amount, string $currency, User $user, array $metadata = []): array
    {
        $session = $this->stripe->checkout->sessions->create([
            'payment_method_types' => ['card'],
            'line_items' => [[
                'price_data' => [
                    'currency' => strtolower($currency),
                    'product_data' => [
                        'name' => 'Restaurant Order/Booking Payment',
                    ],
                    'unit_amount' => (int) round($amount * 100), // Stripe uses smallest unit
                ],
                'quantity' => 1,
            ]],
            'mode' => 'payment',
            'success_url' => $metadata['return_url'] ?? config('app.url').'/payment/success?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $metadata['cancel_url'] ?? config('app.url').'/payment/cancel',
            'customer_email' => $user->email,
            'metadata' => array_merge($metadata, ['user_id' => (string) $user->id]),
        ]);

        return [
            'url' => $session->url,
            'session_id' => $session->id,
        ];
    }

    /**
     * Retrieve Stripe session and return payment intent/session details for verification.
     */
    public function retrieveSession(string $sessionId): ?StripeSession
    {
        try {
            return $this->stripe->checkout->sessions->retrieve($sessionId);
        } catch (\Throwable $e) {
            Log::warning('Stripe retrieve session failed: '.$e->getMessage());
            return null;
        }
    }

    /**
     * Verify webhook signature and return decoded event or null.
     *
     * @param  string  $payload  Raw request body
     * @param  string  $signature  Stripe-Signature header
     */
    public function verifyWebhook(string $payload, string $signature): ?\Stripe\Event
    {
        $secret = config('services.stripe.webhook_secret');
        if (! $secret) {
            return null;
        }
        try {
            return \Stripe\Webhook::constructEvent(
                $payload,
                $signature,
                $secret
            );
        } catch (\Throwable $e) {
            Log::warning('Stripe webhook verification failed: '.$e->getMessage());
            return null;
        }
    }
}
