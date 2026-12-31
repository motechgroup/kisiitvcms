<?php

namespace App\Services;

use App\Models\Donation;
use App\Models\EventTicketOrder;
use App\Models\PaymentGateway;
use App\Models\StreamAccessPass;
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

    /**
     * Fetch settled inbound payments from PayHero's live transactions ledger (`GET /api/v2/transactions`).
     *
     * @return array{api_reachable: bool, inbound: list<array<string, mixed>>}
     */
    public function fetchInboundPayments(?PaymentGateway $gateway = null, int $maxPages = 10): array
    {
        $gateway ??= PaymentGateway::where('code', 'payhero')->first();
        $basicToken = $this->resolveBasicToken($gateway);

        if ($basicToken === '') {
            return ['api_reachable' => false, 'inbound' => []];
        }

        $inbound = [];
        $reachable = false;

        for ($page = 1; $page <= $maxPages; $page++) {
            try {
                $response = Http::connectTimeout(5)
                    ->timeout(15)
                    ->withHeaders([
                        'Authorization' => 'Basic '.$basicToken,
                        'Accept' => 'application/json',
                    ])
                    ->get(self::BASE_URL.'/transactions', [
                        'page' => $page,
                        'per' => 50,
                    ]);

                if (! $response->successful()) {
                    break;
                }

                $reachable = true;
                $data = $response->json() ?? [];
                $rows = is_array($data['transactions'] ?? null) ? $data['transactions'] : [];

                foreach ($rows as $row) {
                    if (is_array($row) && ($row['transaction_type'] ?? '') === 'inbound_payment') {
                        $inbound[] = $row;
                    }
                }

                $nextPage = $data['pagination']['next_page'] ?? null;
                if (empty($nextPage)) {
                    break;
                }
            } catch (\Throwable $e) {
                Log::warning('PayHero transactions list fetch failed', [
                    'page' => $page,
                    'error' => $e->getMessage(),
                ]);
                break;
            }
        }

        return ['api_reachable' => $reachable, 'inbound' => $inbound];
    }

    /**
     * Validate all PayHero SOD passes, ticket orders, and donations against PayHero's live ledger/status API,
     * promoting genuinely settled transactions and deleting unvalidated ones when `$deleteUnverified` is true.
     *
     * @return array{api_reachable: bool, inbound_count: int, verified_passes: int, deleted_passes: int, verified_orders: int, deleted_orders: int, verified_donations: int, deleted_donations: int, verified_refs: list<string>, deleted_refs: list<string>}
     */
    public function reconcileRecords(bool $deleteUnverified = false, ?PaymentGateway $gateway = null): array
    {
        $gateway ??= PaymentGateway::where('code', 'payhero')->first();
        $ledger = $this->fetchInboundPayments($gateway);
        $apiReachable = $ledger['api_reachable'];

        $byExternal = [];
        $byProvider = [];
        $byTxRef = [];

        foreach ($ledger['inbound'] as $tx) {
            $ext = trim((string) ($tx['external_reference'] ?? ''));
            $prov = trim((string) ($tx['provider_reference'] ?? ''));
            $txRef = trim((string) ($tx['transaction_reference'] ?? ''));

            if ($ext !== '') {
                $byExternal[$ext] = $tx;
            }
            if ($prov !== '') {
                $byProvider[$prov] = $tx;
            }
            if ($txRef !== '') {
                $byTxRef[$txRef] = $tx;
            }
        }

        $summary = [
            'api_reachable' => $apiReachable,
            'inbound_count' => count($ledger['inbound']),
            'verified_passes' => 0,
            'deleted_passes' => 0,
            'verified_orders' => 0,
            'deleted_orders' => 0,
            'verified_donations' => 0,
            'deleted_donations' => 0,
            'verified_refs' => [],
            'deleted_refs' => [],
        ];

        $findMatch = function (array $candidates, float $expectedAmount) use ($byExternal, $byProvider, $byTxRef, $gateway): ?array {
            foreach ($candidates as $candidate) {
                $key = trim((string) $candidate);
                if ($key === '') {
                    continue;
                }

                $tx = $byExternal[$key] ?? $byProvider[$key] ?? $byTxRef[$key] ?? null;
                if (is_array($tx)) {
                    $paidAmt = isset($tx['amount']) ? (float) $tx['amount'] : 0.0;
                    if ($expectedAmount <= 0 || $paidAmt + 0.01 >= $expectedAmount) {
                        return [
                            'receipt' => (string) ($tx['provider_reference'] ?: ($tx['transaction_reference'] ?: $key)),
                            'raw' => $tx,
                        ];
                    }
                }
            }

            foreach ($candidates as $candidate) {
                $key = trim((string) $candidate);
                if ($key === '') {
                    continue;
                }

                $status = $this->queryTransactionStatus($key, $gateway, $expectedAmount);
                if ($status['status'] === 'paid') {
                    return [
                        'receipt' => (string) ($status['receipt'] ?: $key),
                        'raw' => $status['raw'],
                    ];
                }
            }

            return null;
        };

        // 1. Reconcile SOD Stream Access Passes
        StreamAccessPass::where('gateway_code', 'payhero')->each(function (StreamAccessPass $pass) use ($findMatch, $deleteUnverified, $apiReachable, &$summary): void {
            $meta = is_array($pass->metadata) ? $pass->metadata : [];
            $match = $findMatch([
                $pass->order_reference,
                $pass->external_reference,
                $pass->checkout_request_id,
                $meta['payhero_reference'] ?? '',
            ], (float) $pass->amount);

            if ($match) {
                $meta['payment_details'] = array_merge(
                    is_array($meta['payment_details'] ?? null) ? $meta['payment_details'] : [],
                    self::buildPaymentDetails($match['raw'], $meta['stk_phone'] ?? $pass->buyer_phone, $match['receipt']),
                    ['verified_via' => 'payhero_reconcile']
                );
                $meta['stk_status'] = 'paid';
                $meta['stk_error'] = null;

                $pass->update([
                    'status' => $pass->status === 'revoked' ? 'revoked' : 'paid',
                    'external_reference' => $match['receipt'],
                    'paid_at' => $pass->paid_at ?? now(),
                    'metadata' => $meta,
                ]);

                $summary['verified_passes']++;
                $summary['verified_refs'][] = $pass->order_reference.' ('.$match['receipt'].')';
            } elseif ($deleteUnverified && $apiReachable) {
                $summary['deleted_refs'][] = $pass->order_reference;
                $summary['deleted_passes']++;
                $pass->delete();
            }
        });

        // 2. Reconcile Event Ticket Orders
        EventTicketOrder::where('gateway_code', 'payhero')->each(function (EventTicketOrder $order) use ($findMatch, $deleteUnverified, $apiReachable, &$summary): void {
            $meta = is_array($order->metadata) ? $order->metadata : [];
            $match = $findMatch([
                $order->order_reference,
                $order->external_reference,
                $order->checkout_request_id,
            ], (float) $order->total_amount);

            if ($match) {
                $meta['stk_status'] = 'paid';
                $meta['stk_error'] = null;
                $meta['payhero_verified_at'] = now()->toDateTimeString();
                $order->update(['metadata' => $meta]);

                if ($order->status !== 'paid' || ! $order->tickets()->exists()) {
                    app(TicketFulfillmentService::class)->fulfillOrder($order, $match['receipt']);
                } else {
                    $order->update(['external_reference' => $match['receipt']]);
                }

                $summary['verified_orders']++;
                $summary['verified_refs'][] = $order->order_reference.' ('.$match['receipt'].')';
            } elseif ($deleteUnverified && $apiReachable) {
                $summary['deleted_refs'][] = $order->order_reference;
                $summary['deleted_orders']++;
                $order->tickets()->delete();
                $order->delete();
            }
        });

        // 3. Reconcile Donations
        Donation::where('gateway_code', 'payhero')->each(function (Donation $donation) use ($findMatch, $deleteUnverified, $apiReachable, &$summary): void {
            $meta = is_array($donation->metadata) ? $donation->metadata : [];
            $match = $findMatch([
                $donation->transaction_reference,
                $donation->external_reference,
                $meta['payhero_reference'] ?? '',
            ], (float) $donation->amount);

            if ($match) {
                $meta['stk_status'] = 'paid';
                $meta['stk_error'] = null;
                $meta['payhero_verified_at'] = now()->toDateTimeString();

                $donation->update([
                    'status' => 'completed',
                    'external_reference' => $match['receipt'],
                    'paid_at' => $donation->paid_at ?? now(),
                    'metadata' => $meta,
                ]);

                $summary['verified_donations']++;
                $summary['verified_refs'][] = $donation->transaction_reference.' ('.$match['receipt'].')';
            } elseif ($deleteUnverified && $apiReachable) {
                $summary['deleted_refs'][] = $donation->transaction_reference;
                $summary['deleted_donations']++;
                $donation->delete();
            }
        });

        return $summary;
    }
}
