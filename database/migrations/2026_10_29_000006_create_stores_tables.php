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
        Schema::create('stores', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('market_id')->constrained('markets')->restrictOnDelete();
            $table->foreignId('store_type_id')->nullable()->constrained('store_types')->nullOnDelete();
            $table->foreignId('governorate_id')->nullable()->constrained('governorates')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->string('district')->nullable();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->string('slug');
            $table->text('description')->nullable();
            $table->string('contact_phone', 20)->nullable();
            $table->string('logo_key')->nullable();
            $table->string('storefront_photo_key')->nullable();
            $table->string('interior_photo_key')->nullable();
            $table->string('license_document_key')->nullable(); // Commercial register doc key
            $table->text('rejection_reason')->nullable();
            $table->string('status', 32)->default('draft'); // draft|pending_review|active|suspended
            $table->string('verification_status', 32)->default('draft'); // draft|pending_verification|under_review|verified|rejected|suspended
            $table->string('visibility', 32)->default('hidden'); // hidden|public
            $table->string('category_scope', 32)->default('preset'); // preset|custom
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['merchant_id', 'slug']);
            $table->index(['market_id', 'status', 'visibility']);
            $table->index(['store_type_id', 'verification_status']);
            $table->index(['store_type_id', 'category_scope']);
            $table->index('verification_status');
        });

        Schema::create('store_locations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->unique()->constrained('stores')->cascadeOnDelete();
            $table->text('address_text');
            $table->string('plus_code', 64)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('place_id')->nullable();
            $table->timestamps();
        });

        Schema::create('store_hours', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday'); // 0 = Sunday, ..., 6 = Saturday
            $table->time('opens_at')->nullable();
            $table->time('closes_at')->nullable();
            $table->boolean('is_closed')->default(false);
            $table->timestamps();

            $table->index(['store_id', 'weekday']);
        });

        Schema::create('store_categories', function (Blueprint $table): void {
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->primary(['store_id', 'category_id']);
        });

        Schema::create('store_media', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->string('object_key');
            $table->string('kind', 32)->default('photo'); // photo|logo|banner
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['store_id', 'sort_order']);
        });

        Schema::create('store_verification_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('decision', 32); // verified|rejected|needs_changes
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['store_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('store_verification_reviews');
        Schema::dropIfExists('store_media');
        Schema::dropIfExists('store_categories');
        Schema::dropIfExists('store_hours');
        Schema::dropIfExists('store_locations');
        Schema::dropIfExists('stores');
    }
};
