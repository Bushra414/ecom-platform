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
        Schema::create('delivery_pricing_configs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('fuel_type', 32)->default('petrol'); // petrol, diesel, electric
            $table->decimal('fuel_price_per_liter', 8, 2)->default(15.00); // EGP
            $table->decimal('base_charge', 8, 2)->default(25.00); // base charge for delivery order
            $table->decimal('time_compensation_per_minute', 8, 4)->default(0.50); // EGP per minute
            $table->decimal('handling_charge', 8, 2)->default(5.00); // merchant pickup / packaging handling
            $table->decimal('min_suggested_price', 8, 2)->default(30.00);
            $table->decimal('max_suggested_price', 8, 2)->nullable();
            $table->boolean('is_active')->default(false);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_active', 'fuel_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_pricing_configs');
    }
};
