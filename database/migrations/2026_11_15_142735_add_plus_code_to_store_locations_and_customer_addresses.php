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
        Schema::table('store_locations', function (Blueprint $table): void {
            $table->string('plus_code', 64)->nullable()->after('address_text');
        });

        Schema::table('customer_addresses', function (Blueprint $table): void {
            $table->string('plus_code', 64)->nullable()->after('landmark');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('store_locations', function (Blueprint $table): void {
            $table->dropColumn('plus_code');
        });

        Schema::table('customer_addresses', function (Blueprint $table): void {
            $table->dropColumn('plus_code');
        });
    }
};
