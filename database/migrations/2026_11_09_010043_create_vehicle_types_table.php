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
        Schema::create('vehicle_types', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->text('description')->nullable();
            $table->string('fuel_type', 32)->default('petrol'); // petrol, diesel, electric
            $table->decimal('avg_consumption_per_100km', 8, 3)->default(0); // liters per 100km or kWh/100km
            $table->decimal('fuel_price_reference', 8, 2)->default(0); // EGP per liter
            $table->decimal('maintenance_cost_per_km', 8, 4)->default(0); // EGP
            $table->decimal('other_operating_cost_per_km', 8, 4)->default(0); // EGP
            $table->decimal('max_weight_kg', 8, 2)->default(0);
            $table->integer('max_length_cm')->default(0);
            $table->integer('max_width_cm')->default(0);
            $table->integer('max_height_cm')->default(0);
            $table->decimal('base_compensation', 8, 2)->default(0); // minimum base trip pay for vehicle type
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_types');
    }
};
