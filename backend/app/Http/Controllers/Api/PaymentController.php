<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\InitiatePaymentRequest;
use App\Models\Booking;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payment\GooglePayPaymentService;
use App\Services\Payment\PaytmPaymentService;
use App\Services\Payment\StripePaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Payment Controller (API)
 *
 * Initiate payment with Stripe, Paytm, or Google Pay.
 * Creates Payment record and returns redirect URL or client secret for frontend.
 * Webhook endpoints (e.g. Stripe) update payment status asynchronously.
 */
class PaymentController extends Controller
{
    public function __construct(
        protected StripePaymentService $stripe,
        protected PaytmPaymentService $paytm,
        protected GooglePayPaymentService $googlePay
    ) {}

    /**
     * Initiate payment: create Payment record and return gateway-specific payload.
     */
    public function initiate(InitiatePaymentRequest $request): JsonResponse
    {
        $user = $request->user();
        $amount = (float) $request->amount;
        $currency = $request->currency ?? 'INR';
        $gateway = $request->gateway;
        $orderId = $request->order_id;
        $bookingId = $request->booking_id;

        if ($orderId && ! $user->orders()->where('id', $orderId)->exists()) {
            return response()->json(['message' => 'Order not found.'], 404);
        }
        if ($bookingId && ! $user->bookings()->where('id', $bookingId)->exists()) {
            return response()->json(['message' => 'Booking not found.'], 404);
        }

        $payment = new Payment;
        $payment->user_id = $user->id;
        $payment->order_id = $orderId;
        $payment->booking_id = $bookingId;
        $payment->amount = $amount;
        $payment->currency = $currency;
        $payment->status = 'pending';
        $payment->gateway = $gateway;
        $payment->save();

        $returnUrl = $request->return_url ?? config('app.url').'/payment/success';
        $cancelUrl = $request->cancel_url ?? config('app.url').'/payment/cancel';
        $metadata = ['payment_id' => (string) $payment->id, 'return_url' => $returnUrl, 'cancel_url' => $cancelUrl];

        if ($gateway === 'stripe') {
            $result = $this->stripe->createCheckoutSession($amount, $currency, $user, $metadata);
            $payment->update(['gateway_transaction_id' => $result['session_id']]);
            return response()->json([
                'message' => 'Redirect to Stripe Checkout.',
                'payment_id' => $payment->id,
                'redirect_url' => $result['url'],
                'session_id' => $result['session_id'],
            ]);
        }

        if ($gateway === 'paytm') {
            $txnId = 'PAYTM_'.$payment->id.'_'.time();
            $callbackUrl = config('app.url').'/api/payments/paytm-callback?payment_id='.$payment->id;
            $result = $this->paytm->getTransactionUrl($txnId, $amount, $callbackUrl, (string) $user->id);
            $payment->update(['gateway_transaction_id' => $txnId]);
            return response()->json([
                'message' => 'Redirect to Paytm.',
                'payment_id' => $payment->id,
                'redirect_url' => $result['url'],
                'params' => $result['params'],
            ]);
        }

        if ($gateway === 'google_pay') {
            $config = $this->googlePay->getConfig();
            return response()->json([
                'message' => 'Use Google Pay on frontend with Stripe Payment Request or configured processor.',
                'payment_id' => $payment->id,
                'google_pay_config' => $config,
            ]);
        }

        return response()->json(['message' => 'Unknown gateway.'], 400);
    }

    /**
     * Confirm Stripe payment after redirect (session_id in query).
     */
    public function stripeSuccess(Request $request): JsonResponse
    {
        $request->validate(['session_id' => 'required', 'string']);
        $session = $this->stripe->retrieveSession($request->session_id);
        if (! $session || $session->payment_status !== 'paid') {
            return response()->json(['message' => 'Payment not completed.'], 400);
        }
        $payment = Payment::where('gateway_transaction_id', $session->id)->where('gateway', 'stripe')->first();
        if ($payment) {
            $payment->update(['status' => 'completed', 'paid_at' => now(), 'gateway_response' => ['session' => $session->id]]);
        }
        return response()->json(['message' => 'Payment confirmed.', 'payment_id' => $payment?->id]);
    }

    /**
     * Paytm callback (GET): verify checksum and update payment.
     */
    public function paytmCallback(Request $request): JsonResponse
    {
        $paymentId = $request->query('payment_id');
        $payment = Payment::find($paymentId);
        if (! $payment) {
            return response()->json(['message' => 'Payment not found.'], 404);
        }
        $params = $request->all();
        if (! $this->paytm->verifyCallbackChecksum($params)) {
            return response()->json(['message' => 'Invalid checksum.'], 400);
        }
        $status = $params['STATUS'] ?? '';
        $payment->update([
            'status' => $status === 'TXN_SUCCESS' ? 'completed' : 'failed',
            'paid_at' => $status === 'TXN_SUCCESS' ? now() : null,
            'gateway_response' => $params,
            'gateway_transaction_id' => $params['TXNID'] ?? $payment->gateway_transaction_id,
        ]);
        return response()->json(['message' => 'Payment processed.', 'payment_id' => $payment->id, 'status' => $payment->status]);
    }

    /**
     * List payments for authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $payments = $request->user()->payments()->with(['order', 'booking'])->latest()->paginate($request->get('per_page', 15));
        return response()->json($payments);
    }

    /**
     * Show single payment.
     */
    public function show(Request $request, Payment $payment): JsonResponse
    {
        if ($payment->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }
        $payment->load(['order', 'booking']);
        return response()->json($payment);
    }
}
