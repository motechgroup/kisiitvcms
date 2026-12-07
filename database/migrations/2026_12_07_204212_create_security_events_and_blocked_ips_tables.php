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
        if (! Schema::hasTable('blocked_ips')) {
            Schema::create('blocked_ips', function (Blueprint $table) {
                $table->id();
                $table->string('ip_address', 45)->unique();
                $table->string('reason', 255);
                $table->string('source', 30)->default('auto')->index();
                $table->string('severity', 20)->default('high');
                $table->unsignedInteger('hits_blocked')->default(0);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamp('blocked_at')->index();
                $table->timestamp('expires_at')->nullable()->index();
                $table->timestamp('last_seen_at')->nullable();
                $table->foreignId('blocked_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('security_events')) {
            Schema::create('security_events', function (Blueprint $table) {
                $table->id();
                $table->string('ip_address', 45)->index();
                $table->string('attack_type', 60)->index();
                $table->string('severity', 20)->index();
                $table->string('target_url', 500);
                $table->string('http_method', 16)->default('GET');
                $table->text('payload_snippet')->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->string('action_taken', 40)->default('blocked_and_ip_banned');
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('occurred_at')->index();
                $table->timestamps();

                $table->index(['attack_type', 'occurred_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('security_events');
        Schema::dropIfExists('blocked_ips');
    }
};
