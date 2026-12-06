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
        if (! Schema::hasTable('event_scanners')) {
            Schema::create('event_scanners', function (Blueprint $table) {
                $table->id();
                $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('scanner_token', 64)->unique();
                $table->string('activation_code', 4);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamp('activated_at')->nullable();
                $table->timestamp('last_scanned_at')->nullable();
                $table->unsignedInteger('scans_count')->default(0);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['event_id', 'is_active']);
            });
        }

        if (! Schema::hasTable('event_ticket_scans')) {
            Schema::create('event_ticket_scans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
                $table->foreignId('event_scanner_id')->constrained('event_scanners')->cascadeOnDelete();
                $table->foreignId('event_ticket_id')->nullable()->constrained('event_tickets')->nullOnDelete();
                $table->string('scanned_code', 150);
                $table->string('result', 30)->index();
                $table->string('notes', 255)->nullable();
                $table->timestamp('scanned_at')->index();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();

                $table->index(['event_id', 'scanned_at']);
            });
        }

        if (! Schema::hasColumn('event_tickets', 'checked_in_scanner_id')) {
            Schema::table('event_tickets', function (Blueprint $table) {
                $table->foreignId('checked_in_scanner_id')
                    ->nullable()
                    ->after('checked_in_by')
                    ->constrained('event_scanners')
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('event_tickets', 'checked_in_scanner_id')) {
            Schema::table('event_tickets', function (Blueprint $table) {
                $table->dropConstrainedForeignId('checked_in_scanner_id');
            });
        }

        Schema::dropIfExists('event_ticket_scans');
        Schema::dropIfExists('event_scanners');
    }
};
