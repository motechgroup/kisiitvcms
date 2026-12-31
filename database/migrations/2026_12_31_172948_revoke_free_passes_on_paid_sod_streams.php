<?php

use App\Models\LiveStream;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Flush previously issued free passes on any SOD stream where payment is now active.
     */
    public function up(): void
    {
        LiveStream::query()
            ->where('is_sod', true)
            ->each(function (LiveStream $stream): void {
                $stream->revokeFreePassesForPaidRegions();
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // One-time state cleanup; do not restore revoked free passes automatically.
    }
};
