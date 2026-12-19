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
        Schema::table('live_streams', function (Blueprint $table): void {
            $table->decimal('sod_international_price', 12, 2)->nullable()->after('sod_currency');
            $table->string('sod_international_currency', 10)->nullable()->default('USD')->after('sod_international_price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('live_streams', function (Blueprint $table): void {
            $table->dropColumn(['sod_international_price', 'sod_international_currency']);
        });
    }
};
