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
        Schema::create('onboarding_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->unique()->constrained('merchants')->cascadeOnDelete();
            $table->boolean('business_created')->default(false);
            $table->boolean('store_created')->default(false);
            $table->boolean('first_listing_submitted')->default(false);
            $table->boolean('first_listing_approved')->default(false);
            $table->boolean('store_published')->default(false);
            $table->boolean('verification_submitted')->default(false);
            $table->boolean('verification_approved')->default(false);
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('onboarding_progress');
    }
};
