<?php

use App\Models\PaymentGateway;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Seed PayHero gateway record so admins can configure API keys and enable it from Admin -> Payment Gateways.
     */
    public function up(): void
    {
        if (! Schema::hasTable('payment_gateways')) {
            return;
        }

        PaymentGateway::ensureDefaultsExist();
        Cache::forget('active_public_payment_gateways_v2');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Gateway rows remain configurable in admin.
    }
};
