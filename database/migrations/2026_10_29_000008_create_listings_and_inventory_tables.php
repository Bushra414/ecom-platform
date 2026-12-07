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
        Schema::create('listings', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->string('seller_sku')->nullable();
            $table->decimal('price', 18, 4);
            $table->decimal('compare_at_price', 18, 4)->nullable();
            $table->decimal('cost_price', 12, 4)->nullable();
            $table->char('currency', 3)->default('EGP');
            $table->string('condition', 32)->default('new'); // new|used|refurbished
            $table->string('status', 32)->default('draft'); // draft|pending_review|active|paused|rejected|archived
            $table->string('visibility', 32)->default('hidden'); // hidden|public|unlisted
            $table->text('rejection_reason')->nullable();
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['store_id', 'status']);
            $table->index(['product_variant_id', 'status']);
            $table->index(['merchant_id', 'status']);
            $table->index(['status', 'visibility']);
        });

        Schema::create('listing_media', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('listing_id')->constrained('listings')->cascadeOnDelete();
            $table->string('object_key');
            $table->json('variants')->nullable();
            $table->string('format', 16)->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedBigInteger('file_size_bytes')->nullable();
            $table->string('original_key')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['listing_id', 'sort_order']);
        });

        Schema::create('listing_warranties', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('listing_id')->constrained('listings')->cascadeOnDelete();
            $table->string('warranty_type', 32)->default('none'); // none|seller|manufacturer|platform
            $table->unsignedSmallInteger('months')->nullable();
            $table->text('terms_ar')->nullable();
            $table->text('terms_en')->nullable();
            $table->timestamps();

            $table->index('listing_id');
        });

        Schema::create('listing_status_history', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('listing_id')->constrained('listings')->cascadeOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('listing_id');
        });

        Schema::create('product_match_requests', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('source_product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('target_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('status', 32)->default('pending'); // pending|approved|rejected|merged
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('catalog_proposals', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->string('brand_name')->nullable();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->string('model')->nullable();
            $table->string('suggested_gtin', 14)->nullable();
            $table->json('specifications')->nullable();
            $table->json('sample_images')->nullable();
            $table->string('status', 32)->default('pending'); // pending|approved|rejected|merged
            $table->text('rejection_reason')->nullable();
            $table->foreignId('canonical_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['merchant_id', 'status']);
        });

        Schema::create('inventory_movements', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('listing_id')->constrained('listings')->cascadeOnDelete();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('change_type', 32); // restock|sale|reservation|release|damaged|recount|return
            $table->integer('quantity_before');
            $table->integer('quantity_delta');
            $table->integer('quantity_after');
            $table->string('reason')->nullable();
            $table->string('reference_id', 64)->nullable();
            $table->string('reference_type', 64)->nullable();
            $table->timestamps();

            $table->index(['listing_id', 'created_at']);
            $table->index(['store_id', 'created_at']);
            $table->index(['merchant_id', 'created_at']);
        });

        Schema::create('merchant_discounts', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->decimal('discount_percentage', 5, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['store_id', 'is_active']);
        });

        Schema::create('merchant_discount_listings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('merchant_discount_id')->constrained('merchant_discounts')->cascadeOnDelete();
            $table->foreignId('listing_id')->constrained('listings')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['merchant_discount_id', 'listing_id'], 'md_listing_uniq');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('merchant_discount_listings');
        Schema::dropIfExists('merchant_discounts');
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('catalog_proposals');
        Schema::dropIfExists('product_match_requests');
        Schema::dropIfExists('listing_status_history');
        Schema::dropIfExists('listing_warranties');
        Schema::dropIfExists('listing_media');
        Schema::dropIfExists('listings');
    }
};
