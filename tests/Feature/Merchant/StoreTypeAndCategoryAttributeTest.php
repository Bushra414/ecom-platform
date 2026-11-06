<?php

namespace Tests\Feature\Merchant;

use App\Modules\Catalog\Enums\AttributeInputType;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAttributeValue;
use App\Modules\Stores\Models\StoreType;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreTypeAndCategoryAttributeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
        $this->seed(CategoryAndBrandSeeder::class);
        $this->seed(StoreTypeAndCategoryAttributeSeeder::class);
    }

    public function test_store_types_are_seeded_with_associated_categories(): void
    {
        $electronicsType = StoreType::where('slug', 'appliances-electronics')->first();

        $this->assertNotNull($electronicsType);
        $this->assertNotEmpty($electronicsType->name_ar);
        $this->assertGreaterThan(0, $electronicsType->categories()->count());
    }

    public function test_category_attributes_are_attached_to_categories_and_support_dynamic_specs(): void
    {
        $phonesCategory = Category::where('slug', 'smartphones')->first();
        $this->assertNotNull($phonesCategory);

        $storageAttr = CategoryAttribute::where('category_id', $phonesCategory->id)
            ->where('code', 'storage')
            ->first();

        $this->assertNotNull($storageAttr);
        $this->assertEquals(AttributeInputType::Select, $storageAttr->type);
        $this->assertTrue($storageAttr->is_required);
        $this->assertIsArray($storageAttr->options_json);
        $this->assertCount(4, $storageAttr->options_json);
    }

    public function test_product_attribute_values_can_be_stored_and_retrieved(): void
    {
        $phonesCategory = Category::where('slug', 'smartphones')->first();
        $storageAttr = CategoryAttribute::where('category_id', $phonesCategory->id)
            ->where('code', 'storage')
            ->first();

        $product = Product::create([
            'name_ar' => 'سامسونج جالكسي S24',
            'name_en' => 'Samsung Galaxy S24',
            'primary_category_id' => $phonesCategory->id,
        ]);

        $val = ProductAttributeValue::create([
            'product_id' => $product->id,
            'category_attribute_id' => $storageAttr->id,
            'value_text_ar' => '256 جيجابايت',
            'value_text_en' => '256GB',
        ]);

        $this->assertDatabaseHas('product_attribute_values', [
            'id' => $val->id,
            'product_id' => $product->id,
            'category_attribute_id' => $storageAttr->id,
            'value_text_en' => '256GB',
        ]);

        $this->assertEquals('256GB', $val->display_value);
    }
}
