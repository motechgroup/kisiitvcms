<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sod_report_pins')) {
            Schema::create('sod_report_pins', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('live_stream_id')->constrained('live_streams')->cascadeOnDelete();
                $table->string('label', 80)->nullable();
                $table->string('pin_code', 6);
                $table->boolean('is_active')->default(true);
                $table->string('device_fingerprint_hash', 64)->nullable()->index();
                $table->timestamp('device_bound_at')->nullable();
                $table->string('device_bound_ip', 45)->nullable();
                $table->string('device_bound_agent', 255)->nullable();
                $table->timestamp('last_accessed_at')->nullable();
                $table->timestamps();

                $table->unique(['live_stream_id', 'pin_code']);
            });
        }

        // Backfill any existing shared SOD report PINs from live_streams into sod_report_pins
        $streams = DB::table('live_streams')
            ->whereNotNull('report_auth_code')
            ->where('report_auth_code', '!=', '')
            ->get();

        foreach ($streams as $stream) {
            $exists = DB::table('sod_report_pins')
                ->where('live_stream_id', $stream->id)
                ->where('pin_code', $stream->report_auth_code)
                ->exists();

            if (! $exists) {
                DB::table('sod_report_pins')->insert([
                    'live_stream_id' => $stream->id,
                    'label' => 'Primary PIN',
                    'pin_code' => $stream->report_auth_code,
                    'is_active' => true,
                    'device_fingerprint_hash' => $stream->report_device_fingerprint_hash ?? null,
                    'device_bound_at' => $stream->report_device_bound_at ?? null,
                    'device_bound_ip' => $stream->report_device_bound_ip ?? null,
                    'device_bound_agent' => $stream->report_device_bound_agent ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sod_report_pins');
    }
};
