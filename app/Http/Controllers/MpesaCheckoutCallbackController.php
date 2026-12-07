<?php

namespace App\Http\Controllers;

use App\Models\EventTicketOrder;
use App\Models\StreamAccessPass;
use App\Services\MpesaService;
use App\Services\TicketFulfillmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class MpesaCheckoutCallbackController extends Controller
{
    public function __construct(
        protected TicketFulfillmentService $fulfillmentService,
        protected SodStreamController $sodStreamController
    ) {}

    /**
     * Handle Safaricom Daraja STK Push callbacks for Ticketing and SOD checkout only.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'Body' => ['nullable', 'array'],
            'Body.stkCallback' => ['nullable', 'array'],
            'Body.stkCallback.CheckoutRequestID' => ['nullable', 'string', 'max:120'],
            'Body.stkCallback.ResultCode' => ['nullable', 'integer'],
            'Body.stkCallback.ResultDesc' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json(['ResultCode' => 1, 'ResultDesc' => 'Invalid callback payload structure'], 422);
        }

        $payload = $request->all();
        Log::info('M-Pesa checkout callback received', ['payload' => $payload]);

        $parsed = MpesaService::parseStkCallback($payload);

        if (! $parsed) {
            return response()->json([
                'ResultCode' => 0,
                'ResultDesc' => 'Accepted',
            ]);
        }

        $checkoutRequestId = $parsed['checkout_request_id'];
        $receipt = $parsed['receipt_number'] ?: ('MPESA-'.strtoupper(substr($checkoutRequestId, -8)));

        // 1. Check Event Ticket Orders
        $ticketOrder = EventTicketOrder::where('checkout_request_id', $checkoutRequestId)->first();
        if ($ticketOrder) {
            $meta = $ticketOrder->metadata ?? [];
            $meta['mpesa_callback'] = $parsed;
            $meta['mpesa_callback_at'] = now()->toDateTimeString();

            if ($parsed['result_code'] === 0) {
                $meta['stk_status'] = 'paid';
                $meta['stk_error'] = null;
                $ticketOrder->update(['metadata' => $meta]);

                $this->fulfillmentService->fulfillOrder($ticketOrder, $receipt);
            } else {
                $meta['stk_status'] = 'failed';
                $meta['stk_result_code'] = $parsed['result_code'];
                $meta['stk_error'] = $parsed['result_desc'] ?: 'M-Pesa payment was cancelled or failed.';
                $ticketOrder->update(['metadata' => $meta]);
            }

            return response()->json([
                'ResultCode' => 0,
                'ResultDesc' => 'Accepted',
            ]);
        }

        // 2. Check SOD Stream Access Passes
        $sodPass = StreamAccessPass::where('checkout_request_id', $checkoutRequestId)->first();
        if ($sodPass) {
            $meta = $sodPass->metadata ?? [];
            $meta['mpesa_callback'] = $parsed;
            $meta['mpesa_callback_at'] = now()->toDateTimeString();

            if ($parsed['result_code'] === 0) {
                $meta['stk_status'] = 'paid';
                $meta['stk_error'] = null;
                $sodPass->update(['metadata' => $meta]);

                $this->sodStreamController->markPaidFromMpesa($sodPass, $receipt);
            } else {
                $meta['stk_status'] = 'failed';
                $meta['stk_result_code'] = $parsed['result_code'];
                $meta['stk_error'] = $parsed['result_desc'] ?: 'M-Pesa payment was cancelled or failed.';
                $sodPass->update(['metadata' => $meta]);
            }
        }

        return response()->json([
            'ResultCode' => 0,
            'ResultDesc' => 'Accepted',
        ]);
    }
}
