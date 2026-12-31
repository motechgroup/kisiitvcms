<?php

namespace App\Services;

use App\Models\Donation;
use App\Models\PaymentGateway;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentGatewayService
{
    /**
     * Initialize Paystack checkout and return hosted authorization URL or error.
     *
     * @return array{url: ?string, error: ?string}
     */
    public function initializePaystack(Donation $donation, PaymentGateway $gateway): array
    {
        $secretKey = trim((string) $gateway->secret_key);

        if (empty($secretKey)) {
            return ['url' => null, 'error' => null];
        }

        try {
            $amountInCents = (int) round(((float) $donation->amount) * 100);
            $email = $donation->donor_email ?: 'supporter@kisiitv.co.ke';

            $callbackUrl = trim((string) $gateway->callback_url)
                ?: route('donations.callback', ['gateway' => 'paystack', 'donation' => $donation->transaction_reference]);

            $response = Http::timeout(15)
                ->withToken($secretKey)
                ->post('https://api.paystack.co/transaction/initialize', [
                    'email' => $email,
                    'amount' => $amountInCents,
                    'currency' => $gateway->currency ?: 'KES',
                    'reference' => $donation->transaction_reference,
                    'callback_url' => $callbackUrl,
                    'channels' => ['card', 'apple_pay'],
                    'metadata' => [
                        'donor_name' => $donation->donor_name,
                        'donor_phone' => $donation->donor_phone,
                        'campaign_id' => $donation->campaign_id,
                        'live_stream_id' => $donation->live_stream_id,
                    ],
                ]);

            if ($response->successful() && $response->json('data.authorization_url')) {
                return ['url' => $response->json('data.authorization_url'), 'error' => null];
            }

            $error = $response->json('message') ?? 'Paystack could not initialize checkout.';
            Log::warning('Paystack initialization response failed', ['body' => $response->json()]);

            return ['url' => null, 'error' => $error];
        } catch (\Throwable $e) {
            Log::error('Paystack initialization exception', ['error' => $e->getMessage()]);

            return ['url' => null, 'error' => 'Could not connect to Paystack. Please try again.'];
        }
    }

    /**
     * Initialize Flutterwave checkout and return hosted payment link or error.
     *
     * @return array{url: ?string, error: ?string}
     */
    public function initializeFlutterwave(Donation $donation, PaymentGateway $gateway): array
    {
        $secretKey = trim((string) $gateway->secret_key);

        if (empty($secretKey)) {
            return ['url' => null, 'error' => null];
        }

        try {
            $callbackUrl = route('donations.callback', ['gateway' => 'flutterwave', 'donation' => $donation->transaction_reference]);
            $email = $donation->donor_email ?: 'supporter@kisiitv.co.ke';

            $response = Http::timeout(15)
                ->withToken($secretKey)
                ->post('https://api.flutterwave.com/v3/payments', [
                    'tx_ref' => $donation->transaction_reference,
                    'amount' => (float) $donation->amount,
                    'currency' => $gateway->currency ?: 'KES',
                    'redirect_url' => $callbackUrl,
                    'customer' => [
                        'email' => $email,
                        'phonenumber' => $donation->donor_phone ?: '',
                        'name' => $donation->donor_name ?: 'Kisii TV Supporter',
                    ],
                    'customizations' => [
                        'title' => 'Support Kisii TV',
                        'description' => 'Contribution for '.($donation->campaign?->title ?? 'Kisii TV Newsroom'),
                        'logo' => asset('images/kisii-tv-logo.png'),
                    ],
                ]);

            if ($response->successful() && $response->json('data.link')) {
                return ['url' => $response->json('data.link'), 'error' => null];
            }

            $error = $response->json('message') ?? 'Flutterwave could not initialize checkout.';
            Log::warning('Flutterwave initialization response failed', ['body' => $response->json()]);

            return ['url' => null, 'error' => $error];
        } catch (\Throwable $e) {
            Log::error('Flutterwave initialization exception', ['error' => $e->getMessage()]);

            return ['url' => null, 'error' => 'Could not connect to Flutterwave. Please try again.'];
        }
    }

    /**
     * Initialize Paystack hosted checkout for any generic payment (e.g., event tickets).
     *
     * @param  array<string, mixed>  $metadata
     * @return array{url: ?string, error: ?string}
     */
    public function initializePaystackPayment(
        PaymentGateway $gateway,
        float $amount,
        string $email,
        string $reference,
        string $callbackUrl,
        array $metadata = [],
        ?string $currency = null
    ): array {
        $secretKey = trim((string) $gateway->secret_key);

        if ($secretKey === '') {
            return ['url' => null, 'error' => null];
        }

        try {
            $requestedCurrency = strtoupper($currency ?: ($gateway->currency ?: 'KES'));

            $response = Http::timeout(15)
                ->withToken($secretKey)
                ->post('https://api.paystack.co/transaction/initialize', [
                    'email' => $email,
                    'amount' => (int) round($amount * 100),
                    'currency' => $requestedCurrency,
                    'reference' => $reference,
                    'callback_url' => $callbackUrl,
                    'channels' => ['card', 'apple_pay'],
                    'metadata' => $metadata,
                ]);

            if ($response->successful() && $response->json('data.authorization_url')) {
                return ['url' => $response->json('data.authorization_url'), 'error' => null];
            }

            $error = $response->json('message') ?? 'Paystack could not initialize checkout.';
            if (stripos($error, 'currency') !== false) {
                $error .= " ({$requestedCurrency} must be enabled on your Paystack merchant account, or use PayPal/Flutterwave.)";
            }
            Log::warning('Paystack ticket initialization failed', ['currency' => $requestedCurrency, 'body' => $response->json()]);

            return ['url' => null, 'error' => $error];
        } catch (\Throwable $e) {
            Log::error('Paystack ticket initialization exception', ['error' => $e->getMessage()]);

            return ['url' => null, 'error' => 'Could not connect to Paystack. Please try again.'];
        }
    }

    /**
     * Initialize Flutterwave hosted checkout for any generic payment (e.g., SOD passes or tickets).
     *
     * @param  array{name?: string, email?: string, phone?: string, title?: string, description?: string}  $customer
     * @return array{url: ?string, error: ?string}
     */
    public function initializeFlutterwavePayment(
        PaymentGateway $gateway,
        float $amount,
        string $reference,
        string $callbackUrl,
        array $customer = [],
        ?string $currency = null
    ): array {
        $secretKey = trim((string) $gateway->secret_key);

        if ($secretKey === '') {
            return ['url' => null, 'error' => null];
        }

        try {
            $response = Http::timeout(15)
                ->withToken($secretKey)
                ->post('https://api.flutterwave.com/v3/payments', [
                    'tx_ref' => $reference,
                    'amount' => $amount,
                    'currency' => strtoupper($currency ?: ($gateway->currency ?: 'KES')),
                    'redirect_url' => $callbackUrl,
                    'customer' => [
                        'email' => $customer['email'] ?: 'sod@kisiitv.co.ke',
                        'phonenumber' => $customer['phone'] ?: '',
                        'name' => $customer['name'] ?: 'Kisii TV Viewer',
                    ],
                    'customizations' => [
                        'title' => $customer['title'] ?? 'Kisii TV Streaming',
                        'description' => $customer['description'] ?? 'Kisii TV Stream Access Pass',
                        'logo' => asset('images/kisii-tv-logo.png'),
                    ],
                ]);

            if ($response->successful() && $response->json('data.link')) {
                return ['url' => $response->json('data.link'), 'error' => null];
            }

            $error = $response->json('message') ?? 'Flutterwave could not initialize checkout.';
            Log::warning('Flutterwave generic initialization failed', ['body' => $response->json()]);

            return ['url' => null, 'error' => $error];
        } catch (\Throwable $e) {
            Log::error('Flutterwave generic initialization exception', ['error' => $e->getMessage()]);

            return ['url' => null, 'error' => 'Could not connect to Flutterwave. Please try again.'];
        }
    }

    /**
     * Fetch Paystack transaction data by reference regardless of status (for verification & admin inspection).
     *
     * @return array<string, mixed>|null
     */
    public function fetchPaystackTransaction(string $reference, PaymentGateway $gateway): ?array
    {
        $secretKey = trim((string) $gateway->secret_key);
        if ($secretKey === '') {
            return null;
        }

        try {
            $response = Http::connectTimeout(3)
                ->timeout(10)
                ->withToken($secretKey)
                ->get('https://api.paystack.co/transaction/verify/'.rawurlencode($reference));

            if ($response->successful() && is_array($response->json('data'))) {
                return (array) $response->json('data', []);
            }
        } catch (\Throwable $e) {
            Log::error('Paystack transaction fetch error', ['reference' => $reference, 'error' => $e->getMessage()]);
        }

        return null;
    }

    /**
     * Fetch the latest confirmed successful transactions from Paystack in a single API request for batch reconciliation.
     *
     * @return array<int, array<string, mixed>>|null
     */
    public function listSuccessfulPaystackTransactions(PaymentGateway $gateway, int $perPage = 100): ?array
    {
        $secretKey = trim((string) $gateway->secret_key);
        if ($secretKey === '') {
            return null;
        }

        try {
            $response = Http::connectTimeout(4)
                ->timeout(12)
                ->withToken($secretKey)
                ->get('https://api.paystack.co/transaction', [
                    'status' => 'success',
                    'perPage' => max(10, min(100, $perPage)),
                ]);

            if ($response->successful() && is_array($response->json('data'))) {
                return (array) $response->json('data', []);
            }
        } catch (\Throwable $e) {
            Log::error('Paystack batch transaction list error', ['error' => $e->getMessage()]);
        }

        return null;
    }

    /**
     * Verify Paystack transaction by reference and return transaction payload on success.
     *
     * @return array<string, mixed>|null
     */
    public function verifyPaystackTransaction(string $reference, PaymentGateway $gateway): ?array
    {
        $secretKey = $gateway->secret_key;
        if (empty($secretKey)) {
            return ['status' => 'success'];
        }

        $data = $this->fetchPaystackTransaction($reference, $gateway);

        if ($data !== null && ($data['status'] ?? null) === 'success') {
            return $data;
        }

        return null;
    }

    /**
     * Extract structured payment channel details (M-Pesa vs Card vs Bank, last4, bank, fees, receipt, customer) from Paystack payload.
     *
     * @param  array<string, mixed>  $txData
     * @return array<string, mixed>
     */
    public function extractPaystackPaymentDetails(array $txData): array
    {
        $channel = strtolower(trim((string) ($txData['channel'] ?? data_get($txData, 'authorization.channel', ''))));
        $brand = strtoupper(trim((string) (data_get($txData, 'authorization.brand') ?: data_get($txData, 'authorization.card_type', ''))));
        $last4 = trim((string) data_get($txData, 'authorization.last4', ''));
        $bank = trim((string) data_get($txData, 'authorization.bank', ''));
        $mobileNumber = trim((string) (data_get($txData, 'authorization.mobile_money_number') ?: data_get($txData, 'customer.phone', '')));

        $methodLabel = match ($channel) {
            'mobile_money' => filled($bank) ? "{$bank} Mobile Money" : 'M-Pesa / Mobile Money (Paystack)',
            'apple_pay' => 'Apple Pay'.($last4 !== '' ? " •••• {$last4}" : ''),
            'card' => trim(($brand !== '' ? ucwords(strtolower($brand)) : 'Card').($last4 !== '' ? " •••• {$last4}" : '')),
            'bank', 'bank_transfer' => 'Bank Transfer'.(filled($bank) ? " ({$bank})" : ''),
            default => $channel !== '' ? ucwords(str_replace('_', ' ', $channel)) : 'Paystack Checkout',
        };

        $amountMajor = isset($txData['amount']) ? round(((float) $txData['amount']) / 100, 2) : null;
        $feesMajor = isset($txData['fees']) ? round(((float) $txData['fees']) / 100, 2) : null;

        return array_filter([
            'provider' => 'paystack',
            'channel' => $channel !== '' ? $channel : null,
            'method_label' => $methodLabel,
            'gateway_status' => $txData['status'] ?? null,
            'gateway_response' => $txData['gateway_response'] ?? null,
            'transaction_id' => isset($txData['id']) ? (string) $txData['id'] : null,
            'receipt_number' => $txData['receipt_number'] ?? ($txData['reference'] ?? null),
            'brand' => $brand !== '' ? $brand : null,
            'card_type' => data_get($txData, 'authorization.card_type'),
            'last4' => $last4 !== '' ? $last4 : null,
            'exp_month' => data_get($txData, 'authorization.exp_month'),
            'exp_year' => data_get($txData, 'authorization.exp_year'),
            'bank' => $bank !== '' ? $bank : null,
            'country_code' => data_get($txData, 'authorization.country_code'),
            'account_name' => data_get($txData, 'authorization.account_name'),
            'mobile_money_number' => $mobileNumber !== '' ? $mobileNumber : null,
            'customer_email' => data_get($txData, 'customer.email'),
            'customer_phone' => data_get($txData, 'customer.phone'),
            'currency' => isset($txData['currency']) ? strtoupper((string) $txData['currency']) : null,
            'charged_amount' => $amountMajor,
            'fees' => $feesMajor,
            'net_amount' => ($amountMajor !== null && $feesMajor !== null) ? round($amountMajor - $feesMajor, 2) : null,
            'ip_address' => $txData['ip_address'] ?? null,
            'paid_at' => $txData['paid_at'] ?? null,
            'synced_at' => now()->toDateTimeString(),
        ], fn (mixed $value): bool => $value !== null && $value !== '');
    }

    /**
     * Verify Paystack transaction by reference.
     */
    public function verifyPaystack(string $reference, PaymentGateway $gateway): bool
    {
        return $this->verifyPaystackTransaction($reference, $gateway) !== null;
    }

    /**
     * Verify Flutterwave transaction by ID and return full transaction data on success.
     *
     * @return array<string, mixed>|null
     */
    public function verifyFlutterwaveTransaction(string $transactionId, PaymentGateway $gateway): ?array
    {
        $secretKey = $gateway->secret_key;
        if (empty($secretKey)) {
            return ['status' => 'successful'];
        }

        try {
            $response = Http::timeout(15)
                ->withToken($secretKey)
                ->get("https://api.flutterwave.com/v3/transactions/{$transactionId}/verify");

            if ($response->successful() && $response->json('data.status') === 'successful') {
                return (array) $response->json('data', []);
            }
        } catch (\Throwable $e) {
            Log::error('Flutterwave verification error', ['error' => $e->getMessage()]);
        }

        return null;
    }

    /**
     * Verify Flutterwave transaction by ID.
     */
    public function verifyFlutterwave(string $transactionId, PaymentGateway $gateway): bool
    {
        return $this->verifyFlutterwaveTransaction($transactionId, $gateway) !== null;
    }
}
