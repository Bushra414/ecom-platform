<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('category_attributes', 'is_identity_attribute')) {
            Schema::table('category_attributes', function (Blueprint $table): void {
                $table->boolean('is_identity_attribute')->default(false)->after('is_variant_option');
                $table->index(['category_id', 'is_identity_attribute'], 'cat_attr_identity_idx');
            });
        }

        if (! Schema::hasTable('product_identifier_history')) {
            Schema::create('product_identifier_history', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('product_variant_id')->constrained('product_variants')->cascadeOnDelete();
                $table->string('identifier_type', 32)->default('gtin'); // gtin|internal_sku|alias
                $table->string('old_value', 64)->nullable();
                $table->string('new_value', 64)->nullable();
                $table->boolean('is_verified_gtin')->default(false);
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('reason', 255)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['product_variant_id', 'created_at'], 'pih_variant_created_idx');
                $table->index('new_value', 'pih_new_value_idx');
            });
        }

        if (! Schema::hasTable('barcode_conflicts')) {
            Schema::create('barcode_conflicts', function (Blueprint $table): void {
                $table->id();
                $table->char('public_id', 26)->unique();
                $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
                $table->foreignId('store_id')->nullable()->constrained('stores')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('attempted_gtin', 14);
                $table->foreignId('existing_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
                $table->string('attempted_product_name', 255)->nullable();
                $table->string('source', 32)->default('manual'); // manual|camera|bulk_import
                $table->string('status', 32)->default('open'); // open|resolved|dismissed
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('resolution_notes')->nullable();
                $table->timestamps();

                $table->index('attempted_gtin', 'bc_attempted_gtin_idx');
                $table->index(['status', 'created_at'], 'bc_status_created_idx');
                $table->index(['merchant_id', 'status'], 'bc_merchant_status_idx');
            });
        }

        if (! Schema::hasTable('bulk_product_imports')) {
            Schema::create('bulk_product_imports', function (Blueprint $table): void {
                $table->id();
                $table->char('public_id', 26)->unique();
                $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
                $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('original_filename', 255);
                $table->string('stored_path', 500)->nullable();
                $table->string('file_format', 16); // xlsx|csv
                $table->char('file_hash', 64);
                $table->string('status', 32)->default('uploaded'); // uploaded|validating|ready_for_review|processing|completed|completed_with_errors|failed
                $table->unsignedInteger('total_rows')->default(0);
                $table->unsignedInteger('ready_rows')->default(0);
                $table->unsignedInteger('matched_rows')->default(0);
                $table->unsignedInteger('review_rows')->default(0);
                $table->unsignedInteger('new_product_rows')->default(0);
                $table->unsignedInteger('error_rows')->default(0);
                $table->unsignedInteger('imported_rows')->default(0);
                $table->unsignedInteger('failed_rows')->default(0);
                $table->text('error_summary')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();

                $table->index(['merchant_id', 'store_id', 'status'], 'bpi_merchant_store_status_idx');
                $table->index(['merchant_id', 'file_hash'], 'bpi_merchant_hash_idx');
                $table->index('expires_at', 'bpi_expires_at_idx');
            });
        }

        if (! Schema::hasTable('bulk_product_import_rows')) {
            Schema::create('bulk_product_import_rows', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('bulk_product_import_id')->constrained('bulk_product_imports')->cascadeOnDelete();
                $table->unsignedInteger('row_number');
                $table->char('idempotency_key', 64);
                $table->json('raw_payload');
                $table->json('normalized_payload')->nullable();
                $table->json('validation_errors')->nullable();
                $table->string('match_status', 24)->nullable(); // strong|possible|none
                $table->json('match_candidates')->nullable();
                $table->string('decision', 24)->default('pending'); // pending|use_existing|create_new|skip
                $table->foreignId('selected_product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->foreignId('selected_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
                $table->string('result_status', 24)->default('pending'); // pending|imported|skipped|failed
                $table->text('result_message')->nullable();
                $table->foreignId('result_product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->foreignId('result_listing_id')->nullable()->constrained('listings')->nullOnDelete();
                $table->timestamps();

                $table->unique(['bulk_product_import_id', 'idempotency_key'], 'bpir_import_idemp_uniq');
                $table->index(['bulk_product_import_id', 'match_status'], 'bpir_import_match_idx');
                $table->index(['bulk_product_import_id', 'decision'], 'bpir_import_decision_idx');
                $table->index(['bulk_product_import_id', 'result_status'], 'bpir_import_result_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bulk_product_import_rows');
        Schema::dropIfExists('bulk_product_imports');
        Schema::dropIfExists('barcode_conflicts');
        Schema::dropIfExists('product_identifier_history');

        if (Schema::hasColumn('category_attributes', 'is_identity_attribute')) {
            Schema::table('category_attributes', function (Blueprint $table): void {
                $table->dropIndex('cat_attr_identity_idx');
                $table->dropColumn('is_identity_attribute');
            });
        }
    }
};
