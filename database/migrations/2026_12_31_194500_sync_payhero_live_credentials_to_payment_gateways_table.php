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
        PaymentGateway::ensureDefaultsExist();

        $channelId = (string) config('services.payhero.channel_id', '17238');
        $provider = (string) config('services.payhero.provider', 'm-pesa');
        $username = (string) config('services.payhero.username', '');
        $password = (string) config('services.payhero.password', '');
        $callbackUrl = (string) config('services.payhero.callback_url', 'https://kisiitv.co.ke/payhero/callback');

        $payhero = PaymentGateway::where('code', 'payhero')->first();

        if ($payhero) {
            $payhero->update([
                'is_active' => (bool) config('services.payhero.enabled', true),
                'is_test_mode' => false,
                'public_key' => $username,
                'secret_key' => $password,
                'shortcode_or_merchant_id' => $channelId,
                'account_reference' => $provider,
                'callback_url' => $callbackUrl,
                'instructions' => "Enter your M-Pesa phone number (07xx or 01xx) to receive an instant Lipa na M-Pesa STK push prompt (Channel {$channelId}).",
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Intentionally non-destructive so live PayHero credentials are preserved on rollback.
    }
};
