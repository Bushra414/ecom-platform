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
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('slug')->unique();
            $table->string('name_ar');
            $table->string('name_en');
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->string('icon')->nullable();
            $table->string('image_key')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_assignable')->default(true);
            $table->boolean('is_nav_visible')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('parent_id');
            $table->index(['is_active', 'is_nav_visible', 'sort_order'], 'cat_active_nav_sort_idx');
            $table->index(['parent_id', 'is_assignable'], 'cat_parent_assignable_idx');
            $table->index(['is_active', 'name_en'], 'idx_categories_active_name');
        });

        Schema::create('brands', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('logo_key')->nullable();
            $table->timestamps();

            $table->index('name', 'idx_brands_name');
        });

        Schema::create('store_types', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('slug')->unique();
            $table->string('name_ar');
            $table->string('name_en');
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->string('icon')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('store_type_categories', function (Blueprint $table): void {
            $table->foreignId('store_type_id')->constrained('store_types')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->boolean('include_descendants')->default(true);
            $table->timestamps();

            $table->primary(['store_type_id', 'category_id']);
        });

        Schema::create('category_attributes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->string('code', 64);
            $table->string('name_ar');
            $table->string('name_en');
            $table->string('spec_group_en', 100)->nullable();
            $table->string('spec_group_ar', 100)->nullable();
            $table->unsignedInteger('spec_group_order')->default(0);
            $table->string('type', 32)->default('text'); // text, number, select, boolean, date
            $table->boolean('is_active')->default(true);
            $table->boolean('is_required')->default(false);
            $table->string('requirement_level', 20)->default('optional');
            $table->boolean('is_variant_option')->default(false);
            $table->boolean('is_filter')->default(true);
            $table->string('filter_type', 50)->default('checkbox');
            $table->unsignedSmallInteger('filter_order')->default(0);
            $table->boolean('is_searchable')->default(true);
            $table->boolean('is_displayable')->default(true);
            $table->boolean('is_merchant_editable')->default(true);
            $table->string('default_value', 255)->nullable();
            $table->string('help_text_en', 255)->nullable();
            $table->string('help_text_ar', 255)->nullable();
            $table->string('validation_rules', 255)->nullable();
            $table->json('options_json')->nullable(); // For select type: array of {value, label_ar, label_en}
            $table->string('unit', 50)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['category_id', 'is_active', 'sort_order'], 'cat_attr_active_sort_idx');
            $table->unique(['category_id', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('category_attributes');
        Schema::dropIfExists('store_type_categories');
        Schema::dropIfExists('store_types');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('categories');
    }
};
