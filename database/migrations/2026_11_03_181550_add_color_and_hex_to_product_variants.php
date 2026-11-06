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
        Schema::table('product_variants', function (Blueprint $table): void {
            $table->string('color_name_ar')->nullable()->after('canonical_sku');
            $table->string('color_name_en')->nullable()->after('color_name_ar');
            $table->string('color_hex', 7)->nullable()->after('color_name_en');

            $table->index(['product_id', 'color_hex']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table): void {
            $table->dropIndex(['product_id', 'color_hex']);
            $table->dropColumn(['color_name_ar', 'color_name_en', 'color_hex']);
        });
    }
};
