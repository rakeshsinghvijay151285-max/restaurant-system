<?php

namespace App\Services\Payment;

use Illuminate\Support\Facades\Log;

/**
 * Paytm Payment Service
 *
 * Integrates Paytm gateway: generate checksum, build transaction URL for redirect.
 * Uses PAYTM_* env variables. In production, use Paytm's PHP SDK or implement checksum per their docs.
 */
class PaytmPaymentService
{
    protected string $merchantId;
    protected string $merchantKey;
    protected string $environment;
    protected string $website;
    protected string $channelId;
    protected string $industryTypeId;

    public function __construct()
    {
        $this->merchantId = config('services.paytm.merchant_id');
        $this->merchantKey = config('services.paytm.merchant_key');
        $this->environment = config('services.paytm.environment', 'staging');
        $this->website = config('services.paytm.website', 'WEBSTAGING');
        $this->channelId = config('services.paytm.channel_id', 'WEB');
        $this->industryTypeId = config('services.paytm.industry_type_id', 'Retail');
    }

    /**
     * Get Paytm transaction URL and params for frontend redirect.
     *
     * @param  string  $orderId  Unique order/transaction id (our system order id or payment id)
     * @param  float  $amount  Transaction amount
     * @param  string  $callbackUrl  Callback URL after payment
     * @param  string  $customerId  Customer identifier (user id)
     * @return array{url: string, params: array}
     */
    public function getTransactionUrl(string $orderId, float $amount, string $callbackUrl, string $customerId = ''): array
    {
        $baseUrl = $this->environment === 'production'
            ? 'https://securegw.paytm.in'
            : 'https://securegw-stage.paytm.in';

        $params = [
            'MID' => $this->merchantId,
            'ORDER_ID' => $orderId,
            'CUST_ID' => $customerId ?: $orderId,
            'TXN_AMOUNT' => number_format($amount, 2, '.', ''),
            'CHANNEL_ID' => $this->channelId,
            'WEBSITE' => $this->website,
            'INDUSTRY_TYPE_ID' => $this->industryTypeId,
            'CALLBACK_URL' => $callbackUrl,
        ];

        $params['CHECKSUMHASH'] = $this->generateChecksum($params);

        return [
            'url' => $baseUrl.'/order/process',
            'params' => $params,
        ];
    }

    /**
     * Generate Paytm checksum (simplified; production should use Paytm's official checksum utility).
     */
    protected function generateChecksum(array $params): string
    {
        $payload = '';
        ksort($params);
        foreach ($params as $key => $value) {
            if ($key !== 'CHECKSUMHASH') {
                $payload .= $value.'|';
            }
        }
        $payload = rtrim($payload, '|');
        // In production use: (new PaytmChecksum())->getChecksumFromString($payload, $this->merchantKey);
        return hash_hmac('sha256', $payload, $this->merchantKey);
    }

    /**
     * Verify callback checksum from Paytm response.
     */
    public function verifyCallbackChecksum(array $params): bool
    {
        $received = $params['CHECKSUMHASH'] ?? '';
        unset($params['CHECKSUMHASH']);
        $calculated = $this->generateChecksum($params);
        return hash_equals($calculated, $received);
    }
}
