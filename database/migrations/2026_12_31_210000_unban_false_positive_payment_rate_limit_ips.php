<?php

use App\Models\BlockedIp;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove accidental auto-bans triggered by overly strict payment/SOD rate limiters on mobile CGNAT IPs.
     */
    public function up(): void
    {
        if (! Schema::hasTable('blocked_ips')) {
            return;
        }

        BlockedIp::query()
            ->where('source', 'auto')
            ->where(function ($query): void {
                $query->where('reason', 'like', 'Automated API/rate-limit flood on stk-push%')
                    ->orWhere('reason', 'like', 'Automated API/rate-limit flood on checkout-submit%')
                    ->orWhere('reason', 'like', 'Automated API/rate-limit flood on api-polling%')
                    ->orWhere('reason', 'like', 'Automated API/rate-limit flood on public-browse%');
            })
            ->delete();

        Cache::forget(BlockedIp::CACHE_KEY);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
