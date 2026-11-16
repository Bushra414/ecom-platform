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
        Schema::create('markets', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('city_id')->constrained('cities')->restrictOnDelete();
            $table->string('name_ar');
            $table->string('name_en');
            $table->string('slug')->unique();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->string('status', 32)->default('active'); // active|inactive|coming_soon
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->json('boundary_coordinates')->nullable();
            $table->string('banner_image_key')->nullable();
            $table->string('opening_hours_note')->nullable();
            $table->timestamps();

            $table->index(['city_id', 'status']);
        });

        Schema::create('market_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('market_id')->constrained('markets')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['market_id', 'category_id']);
        });

        Schema::create('market_addition_requests', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('requested_market_name');
            $table->string('city_name')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 32)->default('pending'); // pending|reviewed|approved|rejected
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('market_addition_requests');
        Schema::dropIfExists('market_categories');
        Schema::dropIfExists('markets');
    }
};
