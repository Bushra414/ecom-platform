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
        Schema::create('delivery_price_estimates', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('pricing_config_id')->constrained('delivery_pricing_configs')->restrictOnDelete();
            $table->foreignId('vehicle_type_id')->constrained('vehicle_types')->restrictOnDelete();
            $table->decimal('merchant_lat', 10, 7)->nullable();
            $table->decimal('merchant_lng', 10, 7)->nullable();
            $table->decimal('customer_lat', 10, 7)->nullable();
            $table->decimal('customer_lng', 10, 7)->nullable();
            $table->decimal('route_distance_km', 8, 3);
            $table->decimal('route_duration_minutes', 8, 2);
            $table->decimal('fuel_cost', 8, 2);
            $table->decimal('maintenance_cost', 8, 2);
            $table->decimal('operating_cost', 8, 2);
            $table->decimal('time_compensation', 8, 2);
            $table->decimal('base_charge', 8, 2);
            $table->decimal('handling_charge', 8, 2);
            $table->decimal('suggested_price', 8, 2);
            $table->json('breakdown_json');
            $table->timestamps();

            $table->index(['pricing_config_id', 'vehicle_type_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_price_estimates');
    }
};
