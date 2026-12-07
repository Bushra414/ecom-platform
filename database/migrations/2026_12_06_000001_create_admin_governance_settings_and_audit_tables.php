<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 120)->unique();
            $table->string('group', 40)->index(); // marketplace|delivery|driver_vehicle
            $table->text('value')->nullable();
            $table->string('type', 24)->default('string'); // string|integer|float|boolean|json
            $table->string('description_en')->nullable();
            $table->string('description_ar')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('platform_setting_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('platform_setting_id')->constrained('platform_settings')->cascadeOnDelete();
            $table->string('key', 120)->index();
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('delivery_subsidy_rules', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('name_en', 120);
            $table->string('name_ar', 120);
            $table->decimal('min_order_value', 18, 4)->default(0);
            $table->decimal('max_order_value', 18, 4)->nullable();
            $table->decimal('subsidy_percentage', 5, 2)->default(0);
            $table->boolean('is_legacy_fixed')->default(false);
            $table->string('subsidy_type', 24)->default('percentage'); // fixed|percentage
            $table->decimal('subsidy_value', 18, 4)->default(0);
            $table->decimal('max_platform_subsidy', 18, 4)->nullable();
            $table->unsignedInteger('priority')->default(100);
            $table->timestamp('effective_from')->nullable();
            $table->timestamp('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_active', 'priority']);
            $table->index(['is_active', 'is_legacy_fixed', 'min_order_value'], 'delivery_subsidy_active_tier_idx');
        });

        Schema::create('catalog_merge_histories', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('primary_product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('merged_product_id')->constrained('products')->cascadeOnDelete();
            $table->json('resolved_specs_json')->nullable();
            $table->unsignedInteger('reassigned_variants_count')->default(0);
            $table->unsignedInteger('reassigned_listings_count')->default(0);
            $table->text('reason')->nullable();
            $table->foreignId('merged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index('primary_product_id');
        });

        Schema::create('admin_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80)->index();
            $table->string('auditable_type', 120)->nullable();
            $table->string('auditable_id', 64)->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->string('reference_id', 64)->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['auditable_type', 'auditable_id']);
        });

        Schema::table('catalog_proposals', function (Blueprint $table): void {
            $table->foreignId('store_id')->nullable()->after('merchant_id')->constrained('stores')->nullOnDelete();
            $table->foreignId('listing_id')->nullable()->after('canonical_product_id')->constrained('listings')->nullOnDelete();
            $table->text('admin_notes')->nullable()->after('rejection_reason');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->text('totp_secret')->nullable()->after('remember_token');
            $table->timestamp('totp_enabled_at')->nullable()->after('totp_secret');
            $table->text('totp_recovery_codes')->nullable()->after('totp_enabled_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['totp_secret', 'totp_enabled_at', 'totp_recovery_codes']);
        });

        Schema::table('catalog_proposals', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('listing_id');
            $table->dropConstrainedForeignId('store_id');
            $table->dropColumn('admin_notes');
        });

        Schema::dropIfExists('admin_audit_logs');
        Schema::dropIfExists('catalog_merge_histories');
        Schema::dropIfExists('delivery_subsidy_rules');
        Schema::dropIfExists('platform_setting_histories');
        Schema::dropIfExists('platform_settings');
    }
};
