<?php

use App\Models\StreamAccessPass;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove unfinished pending checkout passes so only successful paid/authorized passes are stored.
     */
    public function up(): void
    {
        if (! Schema::hasTable('stream_access_passes')) {
            return;
        }

        StreamAccessPass::query()
            ->where('status', 'pending')
            ->where('gateway_code', '!=', StreamAccessPass::GATEWAY_ADMIN_SHARE)
            ->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Unfinished pending passes are ephemeral and not restored.
    }
};
