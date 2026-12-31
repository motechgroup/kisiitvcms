<?php

namespace App\Services;

use App\Models\PaymentGateway;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PayHeroService
{
    public const BASE_URL = 'https://backend.payhero.co.ke/api/v2';

    /**
     * Resolve the Basic Authorization token from gateway settings (supports either a pre-encoded
     * Basic Auth Token in secret_key OR API Username + API Password in public_key + secret_key).
     */
    public function resolveBasicToken(?PaymentGateway $gateway = null): string
    {
        $gateway ??= PaymentGateway::where('code', 'payhero')->first();

        $username = trim((string) ($gateway?->public_key ?: config('services.payhero.username', '')));
        $secret = trim((string) ($gateway?->secret_key ?: config('services.payhero.password', config('services.payhero.basic_token', ''))));

        if ($secret === '') {
            return trim((string) config('services.payhero.basic_token', ''));
        }

        if (stripos($secret, 'Basic ') === 0) {
            return trim(substr($secret, 6));
        }

        if ($username !== '') {
            return base64_encode($username.':'.$secret);
        }

        return $secret;
    }

    /**
     * Format a Kenyan phone number into PayHero's documented 10-digit local format (07XXXXXXXX / 01XXXXXXXX).
     */
    public static function formatLocalPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '254') && strlen($digits) === 12) {
            return '0'.substr($digits, 3);
        }

        if (strlen($digits) === 9 && (str_starts_with($digits, '7') || str_starts_with($digits, '1'))) {
            return '0'.$digits;
        }

        return $digits;
    }

    /**
     * Determine whether PayHero live API credentials and Channel ID are configured.
     */
    public function isConfigured(?PaymentGateway $gateway = null): bool
    {
        $gateway ??= PaymentGateway::where('code', 'payhero')->first();

        $channelId = (int) ($gateway?->shortcode_or_merchant_id ?: config('services.payhero.channel_id', 0));

        return $channelId > 0 && $this->resolveBasicToken($gateway) !== '';
    }

    /**
     * Initiate a PayHero M-Pesa STK Push prompt (`POST /api/v2/payments`).
     *
     * @return array{success: bool, message: string, payhero_reference?: ?string, checkout_request_id?: ?string, phone?: string, is_simulation?: bool}
     */
    public function initiateStkPush(
        string $phone,
        float $amount,
        string $externalReference,
        ?PaymentGateway $gateway = null,
        ?string $callbackUrl = null,
        ?string $customerName = null
    ): array {
        $gateway ??= PaymentGateway::where('code', 'payhero')->first();

        if (! $gateway) {
            return [
                'success' => false,
                'message' => 'PayHero gateway configuration not found.',
            ];
        }

        $formattedPhone = MpesaService::formatPhoneNumber($phone);
        $localPhone = self::formatLocalPhone($formattedPhone);
        if (strlen($formattedPhone) < 12 || strlen($localPhone) !== 10) {
            return [
                'success' => false,
                'message' => 'Please enter a valid Kenyan mobile number (e.g. 0712345678).',
            ];
        }

        $channelId = (int) ($gateway->shortcode_or_merchant_id ?: config('services.payhero.channel_id', 0));
        $basicToken = $this->resolveBasicToken($gateway);

        if ($channelId <= 0 || $basicToken === '') {
            if ($gateway->is_test_mode) {
                $simulatedRef = 'PH-SIM-'.strtoupper(substr(md5($externalReference.microtime()), 0, 10));

                return [
                    'success' => true,
                    'message' => "PayHero test prompt sent to {$formattedPhone}.",
                    'payhero_reference' => $simulatedRef,
                    'checkout_request_id' => $simulatedRef,
                    'phone' => $formattedPhone,
                    'is_simulation' => true,
                ];
            }

            return [
                'success' => false,
                'message' => 'PayHero API credentials or Channel ID are not configured yet in Admin → Payment Gateways.',
            ];
        }

        $resolvedCallback = trim((string) ($callbackUrl ?: $gateway->callback_url ?: config('services.payhero.callback_url')));
        if ($resolvedCallback === '') {
            $resolvedCallback = route('payhero.callback');
        }

        $provider = trim((string) ($gateway->account_reference ?: config('services.payhero.provider', 'm-pesa'))) ?: 'm-pesa';
        $cleanCustomerName = substr(trim((string) preg_replace('/[^\p{L}\p{N}\s\-_.]/u', '', (string) ($customerName ?: 'Kisii TV Customer'))), 0, 40) ?: 'Kisii TV Customer';

        try {
            $response = Http::connectTimeout(5)
                ->timeout(20)
                ->withHeaders([
                    'Authorization' => 'Basic '.$basicToken,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->post(self::BASE_URL.'/payments', [
                    'amount' => (int) ceil($amount),
                    'phone_number' => $localPhone,
                    'channel_id' => $channelId,
                    'provider' => $provider,
                    'external_reference' => $externalReference,
                    'customer_name' => $cleanCustomerName,
                    'callback_url' => $resolvedCallback,
                ]);

            $data = $response->json() ?? [];

            if ($response->successful() && ((bool) ($data['success'] ?? false) || in_array(strtoupper((string) ($data['status'] ?? '')), ['QUEUED', 'SUCCESS'], true))) {
                $ref = (string) ($data['reference'] ?? ($data['CheckoutRequestID'] ?? $externalReference));

                Log::info('PayHero STK push queued', [
                    'external_reference' => $externalReference,
                    'payhero_reference' => $ref,
                    'channel_id' => $channelId,
                    'status' => $data['status'] ?? null,
                ]);

                return [
                    'success' => true,
                    'message' => "M-Pesa prompt sent to {$formattedPhone}. Enter your M-Pesa PIN on your phone to complete payment.",
                    'payhero_reference' => $ref,
                    'checkout_request_id' => (string) ($data['CheckoutRequestID'] ?? $ref),
                    'phone' => $formattedPhone,
                    'is_simulation' => false,
                ];
            }

            $errorMessage = (string) ($data['error_message'] ?? $data['message'] ?? 'PayHero could not send the M-Pesa prompt. Please try again.');
            Log::warning('PayHero STK push rejected', [
                'status' => $response->status(),
                'body' => $data,
                'external_reference' => $externalReference,
            ]);

            return [
                'success' => false,
                'message' => $errorMessage,
            ];
        } catch (\Throwable $e) {
            Log::error('PayHero STK push exception', ['error' => $e->getMessage()]);

            return [
                'success' => false,
                'message' => 'Could not connect to PayHero right now. Please try again shortly.',
            ];
        }
    }

    /**
     * Query PayHero transaction status (`GET /api/v2/transaction-status?reference=...`).
     *
     * @return array{status: string, receipt: ?string, message: ?string, raw: array<string, mixed>}
     */
    public function queryTransactionStatus(string $reference, ?PaymentGateway $gateway = null, ?float $expectedAmount = null): array
    {
        $gateway ??= PaymentGateway::where('code', 'payhero')->first();
        $basicToken = $this->resolveBasicToken($gateway);

        if ($basicToken === '' || trim($reference) === '') {
            return ['status' => 'pending', 'receipt' => null, 'message' => null, 'raw' => []];
        }

        try {
            $response = Http::connectTimeout(3)
                ->timeout(12)
                ->withHeaders([
                    'Authorization' => 'Basic '.$basicToken,
                    'Accept' => 'application/json',
                ])
                ->get(self::BASE_URL.'/transaction-status', [
                    'reference' => $reference,
                ]);

            $data = $response->json() ?? [];
            if (! $response->successful() || ! is_array($data)) {
                return ['status' => 'pending', 'receipt' => null, 'message' => null, 'raw' => []];
            }

            $status = strtoupper(trim((string) ($data['status'] ?? '')));
            $providerReceipt = trim((string) ($data['provider_reference'] ?? ($data['third_party_reference'] ?? '')));
            $receipt = $providerReceipt !== '' ? $providerReceipt : trim((string) ($data['reference'] ?? ''));

            if (in_array($status, ['FAILED', 'CANCELLED', 'TIMEOUT'], true)) {
                $failureReason = trim((string) ($data['ResultDesc'] ?? ($data['error_message'] ?? ($data['message'] ?? ''))));

                Log::warning('PayHero transaction returned failure status', [
                    'reference' => $reference,
                    'status' => $status,
                    'response' => $data,
                ]);

                return [
                    'status' => 'failed',
                    'receipt' => null,
                    'message' => $failureReason !== '' ? $failureReason : 'M-Pesa payment was cancelled or timed out. You can retry below.',
                    'raw' => $data,
                ];
            }

            if ($status === 'SUCCESS') {
                if (array_key_exists('success', $data) && $data['success'] === false) {
                    return ['status' => 'pending', 'receipt' => null, 'message' => null, 'raw' => $data];
                }

                // Require either an actual provider/M-Pesa receipt or an explicit boolean success=true flag
                if ($providerReceipt === '' && ($data['success'] ?? null) !== true) {
                    return ['status' => 'pending', 'receipt' => null, 'message' => null, 'raw' => $data];
                }

                if ($expectedAmount !== null && $expectedAmount > 0 && isset($data['amount']) && is_numeric($data['amount'])) {
                    if ((float) $data['amount'] + 0.01 < $expectedAmount) {
                        Log::warning('PayHero underpayment or amount mismatch rejected', [
                            'reference' => $reference,
                            'expected' => $expectedAmount,
                            'paid' => (float) $data['amount'],
                        ]);

                        return [
                            'status' => 'failed',
                            'receipt' => null,
                            'message' => 'Paid amount did not match the required order total.',
                            'raw' => $data,
                        ];
                    }
                }

                return [
                    'status' => 'paid',
                    'receipt' => $receipt !== '' ? $receipt : $reference,
                    'message' => 'Payment confirmed via PayHero.',
                    'raw' => $data,
                ];
            }

            return [
                'status' => 'pending',
                'receipt' => null,
                'message' => null,
                'raw' => $data,
            ];
        } catch (\Throwable $e) {
            Log::warning('PayHero transaction status exception', [
                'reference' => $reference,
                'error' => $e->getMessage(),
            ]);

            return ['status' => 'pending', 'receipt' => null, 'message' => null, 'raw' => []];
        }
    }

    /**
     * Parse PayHero API v2 callback/webhook JSON payload.
     *
     * @param  array<string, mixed>  $payload
     * @return ?array{success: bool, external_reference: string, receipt_number: ?string, checkout_request_id: ?string, phone: ?string, amount: ?float, fees: ?float, message: string, raw: array<string, mixed>}
     */
    public static function parseCallback(array $payload): ?array
    {
        $response = is_array($payload['response'] ?? null) ? (array) $payload['response'] : $payload;

        $externalRef = trim((string) ($response['User_Reference']
            ?? $response['ExternalReference']
            ?? $response['external_reference']
            ?? $response['BillRefNumber']
            ?? $payload['ExternalReference']
            ?? $payload['external_reference']
            ?? ''));

        if ($externalRef === '') {
            return null;
        }

        $rawStatus = $payload['status'] ?? ($response['status'] ?? ($response['Status'] ?? null));
        $resultCode = $response['ResultCode'] ?? null;
        $hasNumericResultCode = $resultCode !== null && $resultCode !== '' && is_numeric($resultCode);

        $isSuccess = $rawStatus === true
            || $rawStatus === 1
            || $rawStatus === 'true'
            || strtoupper((string) $rawStatus) === 'SUCCESS'
            || ($hasNumericResultCode && (int) $resultCode === 0);

        $receipt = trim((string) ($response['MPESA_Reference']
            ?? $response['MpesaReceiptNumber']
            ?? $response['TransID']
            ?? $response['Transaction_Reference']
            ?? $response['provider_reference']
            ?? ''));

        $phone = trim((string) ($response['Source']
            ?? $response['Phone']
            ?? $response['Phone_Number']
            ?? $response['phone_number']
            ?? $response['MSISDN']
            ?? ''));
        $amount = isset($response['Amount']) ? (float) $response['Amount'] : (isset($response['amount']) ? (float) $response['amount'] : null);
        $fees = isset($response['fee']) ? (float) $response['fee'] : null;

        return [
            'success' => $isSuccess,
            'external_reference' => $externalRef,
            'receipt_number' => $receipt !== '' ? $receipt : null,
            'checkout_request_id' => isset($response['CheckoutRequestID']) ? (string) $response['CheckoutRequestID'] : null,
            'phone' => $phone !== '' ? $phone : null,
            'amount' => $amount,
            'fees' => $fees,
            'message' => (string) ($response['ResultDesc'] ?? ($payload['message'] ?? ($isSuccess ? 'Payment confirmed via PayHero.' : 'M-Pesa payment was cancelled or failed.'))),
            'raw' => $payload,
        ];
    }

    /**
     * Build structured audit details for Admin transaction inspection modal.
     *
     * @param  array<string, mixed>  $sourceData
     * @return array<string, mixed>
     */
    public static function buildPaymentDetails(array $sourceData, ?string $fallbackPhone = null, ?string $fallbackReceipt = null): array
    {
        $receipt = $sourceData['receipt_number'] ?? ($sourceData['provider_reference'] ?? ($sourceData['third_party_reference'] ?? $fallbackReceipt));
        $phone = $sourceData['phone'] ?? ($sourceData['phone_number'] ?? $fallbackPhone);

        return array_filter([
            'provider' => 'payhero',
            'channel' => 'mobile_money',
            'method_label' => 'PayHero (M-Pesa STK)',
            'bank' => 'M-PESA',
            'transaction_id' => $sourceData['checkout_request_id'] ?? ($sourceData['reference'] ?? null),
            'receipt_number' => $receipt,
            'mobile_money_number' => $phone,
            'gateway_status' => 'success',
            'gateway_response' => $sourceData['message'] ?? 'Confirmed via PayHero M-Pesa',
            'fees' => $sourceData['fees'] ?? null,
            'synced_at' => now()->toDateTimeString(),
        ], fn (mixed $v): bool => $v !== null && $v !== '');
    }
}
