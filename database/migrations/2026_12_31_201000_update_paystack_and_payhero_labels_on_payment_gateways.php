<?php

use App\Models\PaymentGateway;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        PaymentGateway::where('code', 'paystack')->update([
            'provider_label' => 'Paystack (Card & Apple Pay)',
            'description' => 'Accept Visa, Mastercard, and Apple Pay payments seamlessly powered by Paystack.',
            'instructions' => 'Complete your payment securely using Visa, Mastercard, or Apple Pay via Paystack Checkout.',
            'display_order' => 2,
        ]);

        PaymentGateway::where('code', 'payhero')->update([
            'provider_label' => 'PayHero (M-Pesa STK)',
            'display_order' => 1,
        ]);

        Cache::forget('active_public_payment_gateways_v2');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Non-destructive label update.
    }
};
