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
        Schema::create('drivers', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->string('national_id')->unique();
            $table->string('phone');
            $table->string('email')->nullable();
            $table->string('photo_key')->nullable();
            $table->string('license_number');
            $table->date('license_expiry')->nullable();
            $table->string('national_id_front_key')->nullable();
            $table->string('national_id_back_key')->nullable();
            $table->string('license_front_key')->nullable();
            $table->string('license_back_key')->nullable();
            $table->string('verification_status', 32)->default('pending'); // pending, verified, rejected, suspended
            $table->string('account_status', 32)->default('active'); // active, suspended, deactivated
            $table->string('availability_status', 24)->default('available')->index();
            $table->boolean('created_by_admin')->default(true);
            $table->text('admin_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['verification_status', 'account_status']);
            $table->index('phone');
        });

        Schema::create('vehicle_types', function (Blueprint $table): void {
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

        Schema::create('driver_vehicles', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('driver_id')->constrained('drivers')->cascadeOnDelete();
            $table->foreignId('vehicle_type_id')->constrained('vehicle_types')->restrictOnDelete();
            $table->string('plate_number');
            $table->string('make');
            $table->string('model');
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('color')->nullable();
            $table->string('registration_doc_key')->nullable();
            $table->string('insurance_doc_key')->nullable();
            $table->string('vehicle_photo_key')->nullable();
            $table->string('verification_status', 32)->default('pending'); // pending, verified, rejected, suspended
            $table->text('admin_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['driver_id', 'verification_status']);
            $table->index('vehicle_type_id');
        });

        Schema::create('delivery_pricing_configs', function (Blueprint $table): void {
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

        Schema::create('delivery_matching_configs', function (Blueprint $table): void {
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

        Schema::create('delivery_price_estimates', function (Blueprint $table): void {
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
        Schema::dropIfExists('delivery_matching_configs');
        Schema::dropIfExists('delivery_pricing_configs');
        Schema::dropIfExists('driver_vehicles');
        Schema::dropIfExists('vehicle_types');
        Schema::dropIfExists('drivers');
    }
};
