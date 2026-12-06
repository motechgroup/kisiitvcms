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
        if (! Schema::hasColumn('event_ticket_orders', 'checkout_request_id')) {
            Schema::table('event_ticket_orders', function (Blueprint $table) {
                $table->string('checkout_request_id', 120)->nullable()->index()->after('external_reference');
            });
        }

        if (! Schema::hasColumn('stream_access_passes', 'checkout_request_id')) {
            Schema::table('stream_access_passes', function (Blueprint $table) {
                $table->string('checkout_request_id', 120)->nullable()->index()->after('external_reference');
            });
        }

        if (! Schema::hasColumn('stream_access_passes', 'metadata')) {
            Schema::table('stream_access_passes', function (Blueprint $table) {
                $table->json('metadata')->nullable()->after('expires_at');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('event_ticket_orders', 'checkout_request_id')) {
            Schema::table('event_ticket_orders', function (Blueprint $table) {
                $table->dropColumn('checkout_request_id');
            });
        }

        if (Schema::hasColumn('stream_access_passes', 'checkout_request_id')) {
            Schema::table('stream_access_passes', function (Blueprint $table) {
                $table->dropColumn('checkout_request_id');
            });
        }

        if (Schema::hasColumn('stream_access_passes', 'metadata')) {
            Schema::table('stream_access_passes', function (Blueprint $table) {
                $table->dropColumn('metadata');
            });
        }
    }
};
