<?php

namespace App\Http\Controllers;

use App\Models\Donation;
use App\Models\EventTicketOrder;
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
        protected SodStreamController $sodStreamController
    ) {}

    /**
     * Handle asynchronous PayHero API v2 STK Push callbacks for SOD, Ticketing, and Donations.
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
        $hasDraft = Cache::has($draftKey);
        $existingPass = StreamAccessPass::where('order_reference', $externalRef)->exists();

        if ($hasDraft || $existingPass) {
            if ($parsed['success']) {
                $this->sodStreamController->markPaidFromPayHeroPayload($externalRef, $parsed, $receipt);
            } else {
                $draft = Cache::get($draftKey);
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
}
