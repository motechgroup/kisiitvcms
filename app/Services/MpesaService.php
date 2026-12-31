<?php

namespace App\Services;

use App\Models\Donation;
use App\Models\PaymentGateway;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MpesaService
{
    /**
     * Format a Kenyan phone number into 254XXXXXXXXX format.
     */
    public static function formatPhoneNumber(string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);

        if (str_starts_with($phone, '0')) {
            $phone = '254'.substr($phone, 1);
        } elseif (str_starts_with($phone, '254')) {
            // Already standard format
        } elseif (str_starts_with($phone, '7') || str_starts_with($phone, '1')) {
            $phone = '254'.$phone;
        }

        return $phone;
    }

    /**
     * Initiate a Lipa na M-Pesa Online STK Push.
     *
     * @return array<string, mixed>
     */
    public function initiateStkPush(Donation $donation, ?PaymentGateway $gateway = null): array
    {
        $gateway = $gateway ?? $donation->paymentGateway ?? PaymentGateway::where('code', 'mpesa')->first();

        if (! $gateway) {
            return [
                'success' => false,
                'message' => 'M-Pesa payment gateway configuration not found.',
            ];
        }

        $phone = self::formatPhoneNumber($donation->donor_phone ?: '');
        if (strlen($phone) < 12) {
            return [
                'success' => false,
                'message' => 'Please provide a valid Safaricom phone number (e.g. 0712345678).',
            ];
        }

        $amount = (int) ceil((float) $donation->amount);
        $shortcode = $gateway->shortcode_or_merchant_id ?: '174379';
        $consumerKey = $gateway->public_key;
        $consumerSecret = $gateway->secret_key;
        $passkey = $gateway->passkey_or_webhook_secret;

        // If Daraja credentials are empty, run simulation
        $isDarajaConfigured = ! empty($consumerKey) && ! empty($consumerSecret) && ! empty($passkey);

        if (! $isDarajaConfigured) {
            $simulatedCheckoutId = 'ws_CO_'.date('YmdHis').'_'.rand(1000, 9999);

            $meta = $donation->metadata ?? [];
            $meta['checkout_request_id'] = $simulatedCheckoutId;
            $meta['stk_phone'] = $phone;
            $meta['stk_mode'] = 'simulation';
            $meta['stk_initiated_at'] = now()->toDateTimeString();
            $donation->update(['metadata' => $meta]);

            return [
                'success' => true,
                'message' => "M-Pesa prompt sent to {$phone}. Please enter your M-Pesa PIN on your phone.",
                'checkout_request_id' => $simulatedCheckoutId,
                'is_simulation' => true,
            ];
        }

        // Live Safaricom Daraja API
        try {
            $authUrl = $gateway->is_test_mode
                ? 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials'
                : 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';

            $tokenResponse = Http::timeout(15)
                ->withBasicAuth($consumerKey, $consumerSecret)
                ->get($authUrl);

            if (! $tokenResponse->successful()) {
                Log::error('M-Pesa Token Error', ['body' => $tokenResponse->body()]);

                return [
                    'success' => false,
                    'message' => 'Could not connect to Safaricom Daraja API. Please check your credentials or use manual Paybill.',
                ];
            }

            $token = $tokenResponse->json('access_token');
            $timestamp = date('YmdHis');
            $password = base64_encode($shortcode.$passkey.$timestamp);

            $stkUrl = $gateway->is_test_mode
                ? 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest'
                : 'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest';

            $callbackUrl = trim((string) $gateway->callback_url) ?: route('donations.webhook', 'mpesa');

            $payload = [
                'BusinessShortCode' => $shortcode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'TransactionType' => 'CustomerPayBillOnline',
                'Amount' => $amount,
                'PartyA' => $phone,
                'PartyB' => $shortcode,
                'PhoneNumber' => $phone,
                'CallBackURL' => $callbackUrl,
                'AccountReference' => $gateway->account_reference ?: 'KISIITV',
                'TransactionDesc' => 'Kisii TV Support '.$donation->transaction_reference,
            ];

            $stkResponse = Http::timeout(20)
                ->withToken($token)
                ->post($stkUrl, $payload);

            $stkData = $stkResponse->json();

            if ($stkResponse->successful() && ($stkData['ResponseCode'] ?? null) === '0') {
                $checkoutRequestId = $stkData['CheckoutRequestID'] ?? null;

                $meta = $donation->metadata ?? [];
                $meta['checkout_request_id'] = $checkoutRequestId;
                $meta['stk_phone'] = $phone;
                $meta['stk_mode'] = 'live';
                $meta['stk_initiated_at'] = now()->toDateTimeString();
                $donation->update(['metadata' => $meta]);

                return [
                    'success' => true,
                    'message' => "M-Pesa prompt sent to {$phone}. Please enter your M-Pesa PIN on your phone.",
                    'checkout_request_id' => $checkoutRequestId,
                    'is_simulation' => false,
                ];
            }

            $errorMsg = $stkData['errorMessage'] ?? $stkData['ResponseDescription'] ?? 'Failed to initiate STK push.';

            return [
                'success' => false,
                'message' => $errorMsg,
            ];
        } catch (\Throwable $e) {
            Log::error('M-Pesa STK Push Exception', ['error' => $e->getMessage()]);

            return [
                'success' => false,
                'message' => 'Network error connecting to Safaricom. Please try again or use manual Paybill.',
            ];
        }
    }

    /**
     * Resolve Ticketing & SOD M-Pesa credentials, preferring Admin Dashboard (PaymentGateway DB)
     * values and falling back to config('services.mpesa_checkout.*').
     *
     * @return array{consumer_key: string, consumer_secret: string, passkey: string, shortcode: string, party_b: string, transaction_type: string, account_reference: string, callback_url: string, is_sandbox: bool}
     */
    public static function resolveCheckoutCredentials(): array
    {
        $gateway = PaymentGateway::where('code', 'mpesa')->first();

        $shortcode = trim((string) ($gateway?->shortcode_or_merchant_id ?: config('services.mpesa_checkout.shortcode')));
        $configPartyB = trim((string) config('services.mpesa_checkout.party_b'));
        $partyB = ($gateway?->shortcode_or_merchant_id && $gateway->shortcode_or_merchant_id !== config('services.mpesa_checkout.shortcode'))
            ? $shortcode
            : ($configPartyB !== '' ? $configPartyB : $shortcode);

        $callbackUrl = trim((string) ($gateway?->callback_url ?: config('services.mpesa_checkout.callback_url')));
        if ($callbackUrl === '' || str_contains($callbackUrl, '/donations/webhook/mpesa')) {
            $callbackUrl = trim((string) config('services.mpesa_checkout.callback_url')) ?: route('mpesa.checkout.callback');
        }

        return [
            'consumer_key' => trim((string) ($gateway?->public_key ?: config('services.mpesa_checkout.consumer_key'))),
            'consumer_secret' => trim((string) ($gateway?->secret_key ?: config('services.mpesa_checkout.consumer_secret'))),
            'passkey' => trim((string) ($gateway?->passkey_or_webhook_secret ?: config('services.mpesa_checkout.passkey'))),
            'shortcode' => $shortcode,
            'party_b' => $partyB,
            'transaction_type' => trim((string) config('services.mpesa_checkout.transaction_type', 'CustomerPayBillOnline')),
            'account_reference' => trim((string) ($gateway?->account_reference ?: config('services.mpesa_checkout.account_reference', 'KISIITV'))),
            'callback_url' => $callbackUrl,
            'is_sandbox' => $gateway !== null
                ? (bool) $gateway->is_test_mode
                : config('services.mpesa_checkout.environment', 'live') === 'sandbox',
        ];
    }

    /**
     * Check whether dedicated M-Pesa Daraja checkout (Ticketing & SOD) is enabled and configured.
     */
    public static function isCheckoutConfigured(): bool
    {
        if (! config('services.mpesa_checkout.enabled', true)) {
            return false;
        }

        $creds = self::resolveCheckoutCredentials();

        return $creds['consumer_key'] !== ''
            && $creds['consumer_secret'] !== ''
            && $creds['passkey'] !== ''
            && $creds['shortcode'] !== '';
    }

    /**
     * Check whether dedicated M-Pesa Daraja checkout is both configured and enabled in Admin.
     */
    public static function isCheckoutEnabled(): bool
    {
        if (! self::isCheckoutConfigured()) {
            return false;
        }

        $mpesaRecord = PaymentGateway::where('code', 'mpesa')->first(['id', 'is_active']);

        if ($mpesaRecord !== null) {
            return (bool) $mpesaRecord->is_active;
        }

        return true;
    }

    /**
     * Return active payment gateways for Ticketing & SOD, ensuring M-Pesa is available
     * only when enabled in Admin and only for KES transactions (excluded for non-KES pricing).
     *
     * @return Collection<int, PaymentGateway>
     */
    public static function gatewaysForTicketingAndSod(?string $currency = null): Collection
    {
        $gateways = PaymentGateway::cachedActivePublic()->values();
        $allowsMpesa = $currency === null || strtoupper(trim($currency)) === 'KES';

        if (! $allowsMpesa) {
            return $gateways
                ->filter(fn (PaymentGateway $gw): bool => ! in_array($gw->code, ['mpesa', 'payhero'], true))
                ->values();
        }

        if ($gateways->contains(fn (PaymentGateway $gw): bool => $gw->code === 'mpesa')) {
            return $gateways;
        }

        if (! self::isCheckoutEnabled()) {
            return $gateways;
        }

        $mpesaGateway = new PaymentGateway([
            'name' => 'M-Pesa',
            'code' => 'mpesa',
            'provider_label' => 'Lipa na M-Pesa (STK Push)',
            'currency' => 'KES',
            'is_active' => true,
            'display_order' => 0,
        ]);

        return collect([$mpesaGateway])->concat($gateways->all())->values();
    }

    /**
     * Initiate a live/sandbox Daraja STK Push for Ticketing or SOD checkout.
     *
     * @return array{success: bool, message: string, checkout_request_id?: ?string, merchant_request_id?: ?string, phone?: string}
     */
    public function initiateCheckoutStkPush(
        string $phone,
        float $amount,
        string $accountReference,
        string $transactionDesc,
        ?string $callbackUrl = null
    ): array {
        if (! self::isCheckoutConfigured()) {
            return [
                'success' => false,
                'message' => 'M-Pesa checkout is currently unavailable. Please choose another payment method.',
            ];
        }

        $formattedPhone = self::formatPhoneNumber($phone);
        if (! preg_match('/^254[17]\d{8}$/', $formattedPhone)) {
            return [
                'success' => false,
                'message' => 'Please enter a valid Kenyan M-Pesa number (e.g. 0712345678 or 0112345678).',
            ];
        }

        $intAmount = max(1, (int) ceil($amount));
        $creds = self::resolveCheckoutCredentials();
        $shortcode = $creds['shortcode'];
        $partyB = $creds['party_b'];
        $transactionType = $creds['transaction_type'];
        $passkey = $creds['passkey'];

        $baseUrl = $this->checkoutBaseUrl($creds['is_sandbox']);
        $resolvedCallback = trim((string) ($callbackUrl ?: $creds['callback_url']));
        if ($resolvedCallback === '') {
            $resolvedCallback = route('mpesa.checkout.callback');
        }

        $cleanAccountRef = substr(preg_replace('/[^A-Za-z0-9]/', '', $accountReference) ?: ($creds['account_reference'] ?: 'KISIITV'), 0, 12);
        $cleanDesc = substr(preg_replace('/[^A-Za-z0-9 ]/', '', $transactionDesc) ?: 'Kisii TV', 0, 13);

        try {
            $token = $this->fetchCheckoutAccessToken($baseUrl, $creds['consumer_key'], $creds['consumer_secret']);

            if (! $token) {
                return [
                    'success' => false,
                    'message' => 'Could not connect to Safaricom M-Pesa right now. Please try again in a moment.',
                ];
            }

            $timestamp = now('Africa/Nairobi')->format('YmdHis');
            $password = base64_encode($shortcode.$passkey.$timestamp);

            $payload = [
                'BusinessShortCode' => $shortcode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'TransactionType' => $transactionType,
                'Amount' => $intAmount,
                'PartyA' => $formattedPhone,
                'PartyB' => $partyB,
                'PhoneNumber' => $formattedPhone,
                'CallBackURL' => $resolvedCallback,
                'AccountReference' => $cleanAccountRef,
                'TransactionDesc' => $cleanDesc,
            ];

            $response = Http::timeout(20)
                ->withToken($token)
                ->post("{$baseUrl}/mpesa/stkpush/v1/processrequest", $payload);

            $data = $response->json() ?? [];

            if ($response->successful() && (string) ($data['ResponseCode'] ?? '') === '0') {
                return [
                    'success' => true,
                    'message' => "M-Pesa prompt sent to {$formattedPhone}. Enter your M-Pesa PIN on your phone to complete payment.",
                    'checkout_request_id' => $data['CheckoutRequestID'] ?? null,
                    'merchant_request_id' => $data['MerchantRequestID'] ?? null,
                    'phone' => $formattedPhone,
                ];
            }

            $errorMsg = $data['errorMessage'] ?? $data['ResponseDescription'] ?? 'Safaricom could not send the M-Pesa prompt. Please try again.';
            Log::warning('M-Pesa checkout STK push rejected', [
                'status' => $response->status(),
                'body' => $data,
                'account_reference' => $cleanAccountRef,
            ]);

            return [
                'success' => false,
                'message' => $errorMsg,
            ];
        } catch (\Throwable $e) {
            Log::error('M-Pesa checkout STK push exception', ['error' => $e->getMessage()]);

            return [
                'success' => false,
                'message' => 'Network error connecting to Safaricom M-Pesa. Please try again.',
            ];
        }
    }

    /**
     * Query Safaricom Daraja STK Push status as a real-time fallback alongside callbacks.
     *
     * @return array{status: string, result_code: ?int, result_desc: ?string}
     */
    public function queryCheckoutStkStatus(string $checkoutRequestId): array
    {
        if (! self::isCheckoutConfigured() || $checkoutRequestId === '') {
            return ['status' => 'pending', 'result_code' => null, 'result_desc' => null];
        }

        $creds = self::resolveCheckoutCredentials();
        $shortcode = $creds['shortcode'];
        $passkey = $creds['passkey'];
        $baseUrl = $this->checkoutBaseUrl($creds['is_sandbox']);

        try {
            $token = $this->fetchCheckoutAccessToken($baseUrl, $creds['consumer_key'], $creds['consumer_secret']);
            if (! $token) {
                return ['status' => 'pending', 'result_code' => null, 'result_desc' => null];
            }

            $timestamp = now('Africa/Nairobi')->format('YmdHis');
            $password = base64_encode($shortcode.$passkey.$timestamp);

            $response = Http::timeout(15)
                ->withToken($token)
                ->post("{$baseUrl}/mpesa/stkpushquery/v1/query", [
                    'BusinessShortCode' => $shortcode,
                    'Password' => $password,
                    'Timestamp' => $timestamp,
                    'CheckoutRequestID' => $checkoutRequestId,
                ]);

            $data = $response->json() ?? [];
            $errorCode = (string) ($data['errorCode'] ?? '');
            $errorMessage = (string) ($data['errorMessage'] ?? '');

            // Safaricom returns 500.001.1001 while user has not yet completed PIN entry
            if (
                $errorCode === '500.001.1001'
                || str_contains(strtolower($errorMessage), 'being processed')
                || str_contains(strtolower($errorMessage), 'still under processing')
            ) {
                return [
                    'status' => 'pending',
                    'result_code' => null,
                    'result_desc' => $errorMessage ?: 'Waiting for M-Pesa PIN confirmation...',
                ];
            }

            if (array_key_exists('ResultCode', $data)) {
                $resultCode = (int) $data['ResultCode'];
                $resultDesc = (string) ($data['ResultDesc'] ?? '');
                $lowerDesc = strtolower($resultDesc);

                if ($resultCode === 0) {
                    return [
                        'status' => 'paid',
                        'result_code' => 0,
                        'result_desc' => $resultDesc ?: 'Payment confirmed via M-Pesa.',
                    ];
                }

                // Safaricom returns ResultCode 4999 ("The transaction is still under processing")
                // while STK push is still in progress — MUST stay pending, never fail.
                if (
                    $resultCode === 4999
                    || str_contains($lowerDesc, 'still under processing')
                    || str_contains($lowerDesc, 'being processed')
                ) {
                    return [
                        'status' => 'pending',
                        'result_code' => $resultCode,
                        'result_desc' => $resultDesc ?: 'The transaction is still under processing...',
                    ];
                }

                return [
                    'status' => 'failed',
                    'result_code' => $resultCode,
                    'result_desc' => $resultDesc ?: 'M-Pesa transaction was cancelled or failed.',
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('M-Pesa STK query exception', ['error' => $e->getMessage()]);
        }

        return ['status' => 'pending', 'result_code' => null, 'result_desc' => null];
    }

    /**
     * Parse Safaricom Daraja STK Push callback payload.
     *
     * @param  array<string, mixed>  $payload
     * @return ?array{checkout_request_id: string, merchant_request_id: ?string, result_code: int, result_desc: string, receipt_number: ?string, amount: ?float, phone: ?string}
     */
    public static function parseStkCallback(array $payload): ?array
    {
        $callback = $payload['Body']['stkCallback'] ?? null;

        if (! is_array($callback) || empty($callback['CheckoutRequestID'])) {
            return null;
        }

        $receipt = null;
        $amount = null;
        $phone = null;

        foreach ($callback['CallbackMetadata']['Item'] ?? [] as $item) {
            $name = $item['Name'] ?? '';
            if ($name === 'MpesaReceiptNumber' && isset($item['Value'])) {
                $receipt = (string) $item['Value'];
            } elseif ($name === 'Amount' && isset($item['Value'])) {
                $amount = (float) $item['Value'];
            } elseif ($name === 'PhoneNumber' && isset($item['Value'])) {
                $phone = (string) $item['Value'];
            }
        }

        return [
            'checkout_request_id' => (string) $callback['CheckoutRequestID'],
            'merchant_request_id' => isset($callback['MerchantRequestID']) ? (string) $callback['MerchantRequestID'] : null,
            'result_code' => (int) ($callback['ResultCode'] ?? -1),
            'result_desc' => (string) ($callback['ResultDesc'] ?? ''),
            'receipt_number' => $receipt,
            'amount' => $amount,
            'phone' => $phone,
        ];
    }

    protected function checkoutBaseUrl(bool $isSandbox = false): string
    {
        return $isSandbox
            ? 'https://sandbox.safaricom.co.ke'
            : 'https://api.safaricom.co.ke';
    }

    protected function fetchCheckoutAccessToken(string $baseUrl, string $consumerKey, string $consumerSecret): ?string
    {
        $response = Http::timeout(15)
            ->withBasicAuth($consumerKey, $consumerSecret)
            ->get("{$baseUrl}/oauth/v1/generate?grant_type=client_credentials");

        if (! $response->successful()) {
            Log::error('M-Pesa checkout OAuth token error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;
        }

        $token = $response->json('access_token');

        return is_string($token) && $token !== '' ? $token : null;
    }
}
