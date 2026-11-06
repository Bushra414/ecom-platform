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
        Schema::table('markets', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('status');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->json('boundary_coordinates')->nullable()->after('longitude');
            $table->string('banner_image_key')->nullable()->after('boundary_coordinates');
            $table->string('opening_hours_note')->nullable()->after('banner_image_key');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('markets', function (Blueprint $table) {
            $table->dropColumn([
                'latitude',
                'longitude',
                'boundary_coordinates',
                'banner_image_key',
                'opening_hours_note',
            ]);
        });
    }
};
