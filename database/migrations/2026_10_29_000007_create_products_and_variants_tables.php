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
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->foreignId('primary_category_id')->constrained('categories')->restrictOnDelete();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->string('model')->nullable();
            $table->json('colors')->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->string('catalog_status', 32)->default('active'); // active|provisional|rejected|merged
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['primary_category_id', 'catalog_status']);
            $table->index(['catalog_status', 'created_at']);
        });

        Schema::create('product_categories', function (Blueprint $table): void {
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['product_id', 'category_id']);
        });

        Schema::create('product_variants', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('gtin', 14)->nullable()->unique();
            $table->string('option_signature')->nullable();
            $table->string('canonical_sku')->nullable();
            $table->string('color_name_ar')->nullable();
            $table->string('color_name_en')->nullable();
            $table->string('color_hex', 7)->nullable();
            $table->string('status', 32)->default('active'); // active|inactive|discontinued
            $table->timestamps();

            $table->unique(['product_id', 'option_signature']);
            $table->index('gtin');
            $table->index(['product_id', 'color_hex']);
        });

        Schema::create('product_attribute_values', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('category_attribute_id')->constrained('category_attributes')->cascadeOnDelete();
            $table->text('value_text_ar')->nullable();
            $table->text('value_text_en')->nullable();
            $table->decimal('value_number', 18, 4)->nullable();
            $table->boolean('value_boolean')->nullable();
            $table->json('value_json')->nullable();
            $table->date('value_date')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'category_attribute_id']);
            $table->index(['category_attribute_id', 'value_number'], 'idx_pav_attr_val_num');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_attribute_values');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('product_categories');
        Schema::dropIfExists('products');
    }
};
