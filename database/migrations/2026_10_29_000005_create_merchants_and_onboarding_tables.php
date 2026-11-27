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
        Schema::create('merchants', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('display_name');
            $table->string('legal_name')->nullable();
            $table->string('business_type', 32)->default('retail'); // retail|wholesale|both
            $table->text('description')->nullable();
            $table->string('logo_key')->nullable();
            $table->string('verification_status', 32)->default('not_submitted'); // not_submitted|pending|needs_changes|approved|rejected|suspended
            $table->string('status', 32)->default('active'); // active|suspended|banned
            $table->json('onboarding_progress')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['verification_status', 'status']);
        });

        Schema::create('merchant_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 32)->default('owner'); // owner|manager|staff
            $table->string('status', 32)->default('active'); // active|invited|suspended
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamps();

            $table->unique(['merchant_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('merchant_categories', function (Blueprint $table): void {
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->primary(['merchant_id', 'category_id']);
        });

        Schema::create('merchant_documents', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->string('document_type', 64); // national_id|commercial_register|tax_card|other
            $table->string('private_object_key');
            $table->string('original_filename')->nullable();
            $table->string('mime_type', 128)->nullable();
            $table->unsignedBigInteger('file_size_bytes')->nullable();
            $table->string('status', 32)->default('pending'); // pending|approved|rejected
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['merchant_id', 'status']);
        });

        Schema::create('merchant_verification_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('decision', 32); // approved|rejected|needs_changes
            $table->string('stage', 32)->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['merchant_id', 'created_at']);
        });

        Schema::create('onboarding_progress', function (Blueprint $table): void {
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
        Schema::dropIfExists('merchant_verification_reviews');
        Schema::dropIfExists('merchant_documents');
        Schema::dropIfExists('merchant_categories');
        Schema::dropIfExists('merchant_members');
        Schema::dropIfExists('merchants');
    }
};
