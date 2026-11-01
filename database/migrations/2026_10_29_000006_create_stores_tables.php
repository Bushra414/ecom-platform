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
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('market_id')->constrained('markets')->restrictOnDelete();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->string('slug');
            $table->text('description')->nullable();
            $table->string('contact_phone', 20)->nullable();
            $table->string('whatsapp_phone', 20)->nullable();
            $table->string('status', 32)->default('draft'); // draft|pending_review|active|suspended
            $table->string('visibility', 32)->default('hidden'); // hidden|public
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['merchant_id', 'slug']);
            $table->index(['market_id', 'status', 'visibility']);
        });

        Schema::create('store_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->unique()->constrained('stores')->cascadeOnDelete();
            $table->text('address_text');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('place_id')->nullable();
            $table->timestamps();
        });

        Schema::create('store_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday'); // 0 = Sunday, ..., 6 = Saturday
            $table->time('opens_at')->nullable();
            $table->time('closes_at')->nullable();
            $table->boolean('is_closed')->default(false);
            $table->timestamps();

            $table->index(['store_id', 'weekday']);
        });

        Schema::create('store_categories', function (Blueprint $table) {
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->primary(['store_id', 'category_id']);
        });

        Schema::create('store_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->string('object_key');
            $table->string('kind', 32)->default('photo'); // photo|logo|banner
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['store_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('store_media');
        Schema::dropIfExists('store_categories');
        Schema::dropIfExists('store_hours');
        Schema::dropIfExists('store_locations');
        Schema::dropIfExists('stores');
    }
};
