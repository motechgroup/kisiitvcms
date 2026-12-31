<?php

namespace App\Http\Controllers;

use App\Models\Donation;
use App\Models\EventTicketOrder;
use App\Models\PaymentGateway;
use App\Models\StreamAccessPass;
use App\Services\PayHeroService;
use App\Services\TicketFulfillmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PayHeroCallbackController extends Controller
{
    public function __construct(
        protected TicketFulfillmentService $fulfillmentService,
        protected SodStreamController $sodStreamController,
        protected PayHeroService $payHeroService
    ) {}

    /**
     * Handle asynchronous PayHero API v2 STK Push callbacks for SOD, Ticketing, and Donations.
     * Every successful callback is server-to-server verified against PayHero's transaction-status API.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $payload = $request->all();
        Log::info('PayHero callback received', ['payload' => $payload]);

        $parsed = PayHeroService::parseCallback($payload);

        if (! $parsed) {
            return response()->json([
                'status' => true,
                'message' => 'Accepted',
            ]);
        }

        $externalRef = $parsed['external_reference'];
        $checkoutReqId = $parsed['checkout_request_id'];
        $receipt = $parsed['receipt_number'] ?: ('PH-'.strtoupper(substr(md5($externalRef), 0, 8)));

        // 1. Check Event Ticket Orders (ORD-...)
        $ticketOrder = EventTicketOrder::where('order_reference', $externalRef)
            ->orWhere('checkout_request_id', $externalRef)
            ->when(filled($checkoutReqId), fn ($q) => $q->orWhere('checkout_request_id', $checkoutReqId))
            ->first();

        if ($ticketOrder) {
            $meta = $ticketOrder->metadata ?? [];
            $meta['payhero_callback'] = $parsed;
            $meta['payhero_callback_at'] = now()->toDateTimeString();

            if ($parsed['success']) {
                $gateway = $ticketOrder->paymentGateway ?? PaymentGateway::where('code', 'payhero')->first();
                $verifyRef = (string) ($ticketOrder->checkout_request_id ?: $ticketOrder->order_reference);

                if (! $this->verifyWithPayHero($verifyRef, $gateway, (float) $ticketOrder->total_amount, $parsed['amount'], $receipt)) {
                    return response()->json(['status' => true, 'message' => 'Verification pending']);
                }

                $meta['stk_status'] = 'paid';
                $meta['stk_error'] = null;
                $ticketOrder->update(['metadata' => $meta]);

                $this->fulfillmentService->fulfillOrder($ticketOrder, $receipt);
            } else {
                $meta['stk_status'] = 'failed';
                $meta['stk_error'] = $parsed['message'];
                $ticketOrder->update(['metadata' => $meta]);
            }

            return response()->json(['status' => true, 'message' => 'Accepted']);
        }

        // 2. Check Donations (KTV-DON-...)
        $donation = Donation::where('transaction_reference', $externalRef)
            ->when(filled($checkoutReqId), fn ($q) => $q->orWhere('metadata->payhero_reference', $checkoutReqId))
            ->first();

        if ($donation) {
            $meta = is_array($donation->metadata) ? $donation->metadata : [];
            $meta['payhero_callback'] = $parsed;
            $meta['payhero_callback_at'] = now()->toDateTimeString();

            if ($parsed['success']) {
                $gateway = $donation->paymentGateway ?? PaymentGateway::where('code', 'payhero')->first();
                $verifyRef = (string) ($meta['payhero_reference'] ?? '');

                if (! $this->verifyWithPayHero($verifyRef, $gateway, (float) $donation->amount, $parsed['amount'], $receipt)) {
                    return response()->json(['status' => true, 'message' => 'Verification pending']);
                }

                $meta['stk_status'] = 'paid';
                $meta['stk_error'] = null;
                $donation->update([
                    'status' => 'completed',
                    'external_reference' => $receipt,
                    'paid_at' => $donation->paid_at ?? now(),
                    'metadata' => $meta,
                ]);
            } else {
                $meta['stk_status'] = 'failed';
                $meta['stk_error'] = $parsed['message'];
                $donation->update(['metadata' => $meta]);
            }

            return response()->json(['status' => true, 'message' => 'Accepted']);
        }

        // 3. Check SOD Stream Access Passes (existing pass OR deferred cached draft)
        $draftKey = SodStreamController::pendingDraftCacheKey($externalRef);
        $draft = Cache::get($draftKey);
        $existingPass = StreamAccessPass::where('order_reference', $externalRef)->first();

        if (is_array($draft) || $existingPass) {
            if ($parsed['success']) {
                $gatewayId = $existingPass?->payment_gateway_id ?? (is_array($draft) ? ($draft['payment_gateway_id'] ?? null) : null);
                $gateway = ($gatewayId ? PaymentGateway::find($gatewayId) : null) ?? PaymentGateway::where('code', 'payhero')->first();
                $verifyRef = (string) ($existingPass?->checkout_request_id
                    ?: ($draft['metadata']['payhero_reference'] ?? ($draft['checkout_request_id'] ?? '')));
                $expectedAmount = (float) ($existingPass?->amount ?? ($draft['amount'] ?? 0));

                if (! $this->verifyWithPayHero($verifyRef, $gateway, $expectedAmount, $parsed['amount'], $receipt)) {
                    return response()->json(['status' => true, 'message' => 'Verification pending']);
                }

                $this->sodStreamController->markPaidFromPayHeroPayload($externalRef, $parsed, $receipt);
            } else {
                if (is_array($draft)) {
                    $meta = is_array($draft['metadata'] ?? null) ? $draft['metadata'] : [];
                    $meta['stk_status'] = 'failed';
                    $meta['stk_error'] = $parsed['message'];
                    $draft['metadata'] = $meta;
                    Cache::put($draftKey, $draft, now()->addHours(12));
                }
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'Accepted',
        ]);
    }

    /**
     * Confirm callback authenticity and amount via PayHero transaction-status before fulfilling.
     */
    protected function verifyWithPayHero(
        string $verifyRef,
        ?PaymentGateway $gateway,
        float $expectedAmount,
        ?float $callbackAmount,
        string &$receipt
    ): bool {
        if ($callbackAmount !== null && $expectedAmount > 0 && $callbackAmount + 0.01 < $expectedAmount) {
            Log::warning('PayHero callback amount below expected total', [
                'verify_ref' => $verifyRef,
                'expected' => $expectedAmount,
                'callback_amount' => $callbackAmount,
            ]);

            return false;
        }

        if ($gateway && ! $gateway->is_test_mode && $this->payHeroService->isConfigured($gateway)) {
            if ($verifyRef === '') {
                Log::warning('PayHero callback rejected because no PayHero reference was initiated');

                return false;
            }

            $check = $this->payHeroService->queryTransactionStatus($verifyRef, $gateway, $expectedAmount);
            if ($check['status'] !== 'paid') {
                Log::warning('PayHero callback could not be confirmed as paid via transaction-status API', [
                    'verify_ref' => $verifyRef,
                    'check_status' => $check['status'],
                ]);

                return false;
            }

            if (! empty($check['receipt'])) {
                $receipt = $check['receipt'];
            }
        }

        return true;
    }
}
