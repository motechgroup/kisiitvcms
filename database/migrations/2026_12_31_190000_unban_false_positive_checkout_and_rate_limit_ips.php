<?php

use App\Models\BlockedIp;
use App\Models\SecurityEvent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Unban Kenyan CGNAT/visitor IPs previously locked by rate-limit or checkout false positives.
     */
    public function up(): void
    {
        if (! Schema::hasTable('blocked_ips')) {
            return;
        }

        $realAttackTypes = [
            'sql_injection',
            'xss',
            'rce_command_injection',
            'path_traversal',
            'scanner_probe',
            'bad_bot',
            'webhook_forgery',
            'brute_force',
        ];

        $confirmedAttackerIps = Schema::hasTable('security_events')
            ? SecurityEvent::query()
                ->whereIn('attack_type', $realAttackTypes)
                ->distinct()
                ->pluck('ip_address')
                ->all()
            : [];

        BlockedIp::query()
            ->where(function ($query) use ($confirmedAttackerIps): void {
                $query->where('reason', 'like', '%Rate limiter%')
                    ->orWhere('reason', 'like', '%rate-limit%')
                    ->orWhere('reason', 'like', '%manual completion%')
                    ->orWhere('reason', 'like', '%Bulk firewall ban%');

                if (! empty($confirmedAttackerIps)) {
                    $query->orWhere(function ($sub) use ($confirmedAttackerIps): void {
                        $sub->where('source', 'auto')
                            ->whereNotIn('ip_address', $confirmedAttackerIps);
                    });
                } else {
                    $query->orWhere('source', 'auto');
                }
            })
            ->delete();

        Cache::forget(BlockedIp::CACHE_KEY);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // One-time cleanup of false-positive firewall IP bans.
    }
};
