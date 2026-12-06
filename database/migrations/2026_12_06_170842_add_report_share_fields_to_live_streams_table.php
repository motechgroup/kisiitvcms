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
            if (! Schema::hasColumn('live_streams', 'report_share_token')) {
                $table->string('report_share_token', 64)->nullable()->unique()->after('serve_on_main_live');
            }
            if (! Schema::hasColumn('live_streams', 'report_auth_code')) {
                $table->string('report_auth_code', 6)->nullable()->after('report_share_token');
            }
            if (! Schema::hasColumn('live_streams', 'report_share_enabled')) {
                $table->boolean('report_share_enabled')->default(false)->after('report_auth_code');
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
                ['report_share_token', 'report_auth_code', 'report_share_enabled'],
                fn (string $col): bool => Schema::hasColumn('live_streams', $col)
            );
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
