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
        Schema::create('customer_addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 64)->default('Home');
            $table->string('recipient_name');
            $table->string('phone', 20);
            $table->foreignId('governorate_id')->nullable()->constrained('governorates')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->text('street_address');
            $table->string('building_no', 32)->nullable();
            $table->string('floor_no', 32)->nullable();
            $table->string('apartment_no', 32)->nullable();
            $table->string('landmark')->nullable();
            $table->string('plus_code', 64)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'is_default']);
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('order_number', 32)->unique();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 32)->default('pending'); // pending|confirmed|processing|completed|cancelled
            $table->string('payment_status', 32)->default('pending'); // pending|paid|failed|refunded
            $table->string('payment_method', 32)->default('cash_on_delivery'); // cash_on_delivery|card|meeza|vodafone_cash
            $table->decimal('subtotal', 18, 4);
            $table->decimal('shipping_fee', 18, 4)->default(0);
            $table->decimal('delivery_distance_km', 8, 3)->nullable();
            $table->decimal('gross_delivery_cost', 18, 4)->default(0);
            $table->decimal('platform_delivery_subsidy', 18, 4)->default(0);
            $table->decimal('customer_delivery_contribution', 18, 4)->default(0);
            $table->unsignedBigInteger('applied_subsidy_rule_id')->nullable()->index();
            $table->json('delivery_pricing_snapshot_json')->nullable();
            $table->decimal('discount_amount', 18, 4)->default(0);
            $table->decimal('total_amount', 18, 4);
            $table->json('shipping_address')->nullable();
            $table->text('customer_notes')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('suborders', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->string('suborder_number', 32)->unique();
            $table->string('status', 32)->default('pending'); // pending|in_preparation|ready_for_pickup|handed_to_courier|delivered|cancelled
            $table->string('fulfillment_type', 32)->default('courier_delivery'); // courier_delivery|store_pickup
            $table->string('pickup_code', 16)->nullable();
            $table->char('delivery_otp', 6)->nullable();
            $table->string('delivery_otp_hash')->nullable();
            $table->text('delivery_otp_encrypted')->nullable();
            $table->timestamp('delivery_otp_verified_at')->nullable();
            $table->json('delivery_proof_media')->nullable();
            $table->decimal('subtotal', 18, 4);
            $table->decimal('shipping_fee', 18, 4)->default(0);
            $table->foreignId('delivery_price_estimate_id')->nullable()->constrained('delivery_price_estimates')->nullOnDelete();
            $table->decimal('total_amount', 18, 4);
            $table->decimal('estimated_weight_kg', 8, 2)->default(0);
            $table->string('weight_range', 32)->nullable();
            $table->string('tracking_number', 64)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();

            $table->index(['merchant_id', 'status']);
            $table->index(['store_id', 'status']);
            $table->index('order_id');
        });

        Schema::create('suborder_status_history', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('suborder_id')->constrained('suborders')->cascadeOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_type', 32)->default('system'); // customer|merchant|courier|admin|system
            $table->text('notes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['suborder_id', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('suborder_id')->constrained('suborders')->cascadeOnDelete();
            $table->foreignId('listing_id')->nullable()->constrained('listings')->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('product_name_ar');
            $table->string('product_name_en')->nullable();
            $table->json('selected_color')->nullable();
            $table->decimal('unit_price', 18, 4);
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('total_price', 18, 4);
            $table->timestamps();

            $table->index('order_id');
            $table->index('suborder_id');
            $table->index('listing_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('suborder_status_history');
        Schema::dropIfExists('suborders');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('customer_addresses');
    }
};
