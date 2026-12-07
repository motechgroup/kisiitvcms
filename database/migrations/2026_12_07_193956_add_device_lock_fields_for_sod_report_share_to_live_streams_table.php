<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('live_streams', function (Blueprint $table) {
            if (! Schema::hasColumn('live_streams', 'report_device_fingerprint_hash')) {
                $table->string('report_device_fingerprint_hash', 64)->nullable()->index()->after('report_share_enabled');
            }
            if (! Schema::hasColumn('live_streams', 'report_device_bound_at')) {
                $table->timestamp('report_device_bound_at')->nullable()->after('report_device_fingerprint_hash');
            }
            if (! Schema::hasColumn('live_streams', 'report_device_bound_ip')) {
                $table->string('report_device_bound_ip', 45)->nullable()->after('report_device_bound_at');
            }
            if (! Schema::hasColumn('live_streams', 'report_device_bound_agent')) {
                $table->string('report_device_bound_agent', 255)->nullable()->after('report_device_bound_ip');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('live_streams', function (Blueprint $table) {
            $cols = array_filter(
                ['report_device_fingerprint_hash', 'report_device_bound_at', 'report_device_bound_ip', 'report_device_bound_agent'],
                fn (string $col): bool => Schema::hasColumn('live_streams', $col)
            );
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
