<?php

use App\Services\PayHeroService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $summary = app(PayHeroService::class)->reconcileRecords(deleteUnverified: true);
        Log::info('PayHero migration reconciliation completed', $summary);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
