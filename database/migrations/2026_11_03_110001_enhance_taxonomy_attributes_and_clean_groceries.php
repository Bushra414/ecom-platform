<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('category_attributes', function (Blueprint $table) {
            $table->string('unit', 50)->nullable()->after('options_json');
            $table->string('filter_type', 50)->default('checkbox')->after('is_filter');
            $table->unsignedSmallInteger('filter_order')->default(0)->after('filter_type');
            $table->boolean('is_searchable')->default(true)->after('filter_order');
            $table->boolean('is_displayable')->default(true)->after('is_searchable');
            $table->boolean('is_merchant_editable')->default(true)->after('is_displayable');
            $table->string('default_value', 255)->nullable()->after('is_merchant_editable');
            $table->string('validation_rules', 255)->nullable()->after('default_value');
        });

        Schema::table('product_attribute_values', function (Blueprint $table) {
            $table->json('value_json')->nullable()->after('value_boolean');
            $table->date('value_date')->nullable()->after('value_json');

            $table->index(['category_attribute_id', 'value_number'], 'idx_pav_attr_val_num');
        });

        // Cleanse legacy grocery taxonomy records
        $groceryTypeIds = DB::table('store_types')
            ->whereIn('slug', ['groceries-supermarket', 'supermarket', 'groceries'])
            ->pluck('id');

        $groceryCategoryIds = DB::table('categories')
            ->whereIn('slug', ['groceries', 'pantry-staples', 'beverages-coffee', 'cleaning-household'])
            ->pluck('id');

        if ($groceryTypeIds->isNotEmpty() || $groceryCategoryIds->isNotEmpty()) {
            DB::table('store_type_categories')
                ->whereIn('store_type_id', $groceryTypeIds)
                ->orWhereIn('category_id', $groceryCategoryIds)
                ->delete();

            DB::table('category_attributes')
                ->whereIn('category_id', $groceryCategoryIds)
                ->delete();

            DB::table('categories')
                ->whereIn('id', $groceryCategoryIds)
                ->delete();

            DB::table('store_types')
                ->whereIn('id', $groceryTypeIds)
                ->delete();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_attribute_values', function (Blueprint $table) {
            $table->dropIndex('idx_pav_attr_val_num');
            $table->dropColumn(['value_json', 'value_date']);
        });

        Schema::table('category_attributes', function (Blueprint $table) {
            $table->dropColumn([
                'unit',
                'filter_type',
                'filter_order',
                'is_searchable',
                'is_displayable',
                'is_merchant_editable',
                'default_value',
                'validation_rules',
            ]);
        });
    }
};
