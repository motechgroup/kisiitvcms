<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('live_streams', 'promote_in_header')) {
            return;
        }

        $alreadyPromoted = DB::table('live_streams')
            ->where('is_sod', true)
            ->where('promote_in_header', true)
            ->exists();

        if (! $alreadyPromoted) {
            $latestActiveSodId = DB::table('live_streams')
                ->where('is_sod', true)
                ->where('is_active', true)
                ->whereIn('status', ['scheduled', 'live'])
                ->orderByDesc('id')
                ->value('id');

            if ($latestActiveSodId) {
                DB::table('live_streams')
                    ->where('id', $latestActiveSodId)
                    ->update(['promote_in_header' => true]);
            }
        }

        Cache::forget('header_promoted_sod_stream_v1');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Non-destructive data migration
    }
};
