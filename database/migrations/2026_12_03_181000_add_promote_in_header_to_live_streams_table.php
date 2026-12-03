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
            if (! Schema::hasColumn('live_streams', 'promote_in_header')) {
                $table->boolean('promote_in_header')->default(false)->after('serve_on_main_live');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('live_streams', function (Blueprint $table) {
            if (Schema::hasColumn('live_streams', 'promote_in_header')) {
                $table->dropColumn('promote_in_header');
            }
        });
    }
};
