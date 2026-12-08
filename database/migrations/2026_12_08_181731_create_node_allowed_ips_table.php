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
        if (! Schema::hasTable('node_allowed_ips')) {
            Schema::create('node_allowed_ips', function (Blueprint $table): void {
                $table->id();
                $table->string('ip_address', 45)->unique();
                $table->string('label', 100)->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('node_allowed_ips');
    }
};
