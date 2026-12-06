<?php

use App\Models\PaymentGateway;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $consumerKey = config('services.mpesa_checkout.consumer_key');
        $consumerSecret = config('services.mpesa_checkout.consumer_secret');
        $passkey = config('services.mpesa_checkout.passkey');
        $shortcode = config('services.mpesa_checkout.shortcode', '3573723');
        $accountRef = config('services.mpesa_checkout.account_reference', 'KISIITV');
        $callbackUrl = config('services.mpesa_checkout.callback_url', 'https://kisiitv.co.ke/mpesa/checkout/callback');

        $mpesa = PaymentGateway::where('code', 'mpesa')->first();

        if ($mpesa) {
            // Populate live Daraja credentials into the Admin Payment Gateways table (encrypted at rest)
            // without changing is_active (so Donations remains unaffected if M-Pesa is disabled there).
            $mpesa->update([
                'is_test_mode' => config('services.mpesa_checkout.environment', 'live') === 'sandbox',
                'public_key' => $consumerKey,
                'secret_key' => $consumerSecret,
                'passkey_or_webhook_secret' => $passkey,
                'shortcode_or_merchant_id' => $shortcode,
                'account_reference' => $accountRef,
                'callback_url' => $callbackUrl,
                'instructions' => "Enter your M-Pesa phone number (07xx or 01xx) to receive an instant Lipa na M-Pesa STK push prompt on your phone (Shortcode {$shortcode}, Account {$accountRef}).",
            ]);
        } else {
            PaymentGateway::create([
                'name' => 'M-Pesa (Safaricom Daraja / Paybill)',
                'code' => 'mpesa',
                'provider_label' => 'Lipa na M-Pesa (STK Push & Paybill)',
                'description' => 'Instant mobile money checkout via Safaricom M-Pesa Express (STK Push) for Ticketing & SOD.',
                'is_active' => false,
                'is_test_mode' => config('services.mpesa_checkout.environment', 'live') === 'sandbox',
                'currency' => 'KES',
                'public_key' => $consumerKey,
                'secret_key' => $consumerSecret,
                'passkey_or_webhook_secret' => $passkey,
                'shortcode_or_merchant_id' => $shortcode,
                'account_reference' => $accountRef,
                'callback_url' => $callbackUrl,
                'instructions' => "Enter your M-Pesa phone number (07xx or 01xx) to receive an instant Lipa na M-Pesa STK push prompt on your phone (Shortcode {$shortcode}, Account {$accountRef}).",
                'display_order' => 1,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Intentionally non-destructive so live credentials are not accidentally wiped on rollback.
    }
};
