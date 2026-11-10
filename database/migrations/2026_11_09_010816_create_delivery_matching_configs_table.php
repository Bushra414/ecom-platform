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
        Schema::create('delivery_matching_configs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('initial_radius_km', 5, 2)->default(3.00); // 3 km default
            $table->decimal('radius_expansion_km', 5, 2)->default(2.00); // expand by 2 km if not enough
            $table->decimal('max_radius_km', 5, 2)->default(15.00); // max search radius
            $table->unsignedTinyInteger('max_drivers_per_batch')->default(10);
            $table->unsignedSmallInteger('max_location_age_minutes')->default(30); // max staleness
            $table->string('required_driver_verification_status', 32)->default('verified');
            $table->string('required_vehicle_verification_status', 32)->default('verified');
            $table->boolean('is_active')->default(false);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_matching_configs');
    }
};
