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
        if (! Schema::hasTable('node_activity_logs')) {
            Schema::create('node_activity_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('node_allowed_ip_id')->nullable()->constrained('node_allowed_ips')->nullOnDelete();
                $table->string('ip_address', 45)->index();
                $table->string('client_label', 100)->nullable();
                $table->string('event_type', 40)->index();
                $table->string('command', 255)->nullable();
                $table->string('command_status', 30)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamp('occurred_at')->useCurrent()->index();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('node_activity_logs');
    }
};
