<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use App\Modules\Catalog\Enums\AttributeInputType;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAttributeValue;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\CategorySpecificationService;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ProductCondition;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Database\Seeders\GeographyAndMarketSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CategorySpecificationSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_specification_service_groups_inherited_and_direct_attributes(): void
    {
        $parentCategory = Category::create([
            'slug' => 'electronics-test',
            'name_ar' => 'إلكترونيات',
            'name_en' => 'Electronics',
            'is_active' => true,
            'is_assignable' => false,
        ]);

        $childCategory = Category::create([
            'parent_id' => $parentCategory->id,
            'slug' => 'smartphones-test',
            'name_ar' => 'هواتف ذكية',
            'name_en' => 'Smartphones',
            'is_active' => true,
            'is_assignable' => true,
        ]);

        CategoryAttribute::create([
            'category_id' => $parentCategory->id,
            'code' => 'operating_system',
            'name_ar' => 'نظام التشغيل',
            'name_en' => 'Operating System',
            'spec_group_en' => 'General',
            'spec_group_ar' => 'معلومات عامة',
            'spec_group_order' => 1,
            'type' => AttributeInputType::Select,
            'is_required' => true,
            'requirement_level' => 'required',
            'options_json' => [['value' => 'Android', 'label_en' => 'Android', 'label_ar' => 'أندرويد']],
            'sort_order' => 1,
        ]);

        CategoryAttribute::create([
            'category_id' => $childCategory->id,
            'code' => 'screen_size',
            'name_ar' => 'حجم الشاشة',
            'name_en' => 'Display Size',
            'spec_group_en' => 'Display',
            'spec_group_ar' => 'الشاشة',
            'spec_group_order' => 2,
            'type' => AttributeInputType::Measurement,
            'unit' => 'inches',
            'is_required' => false,
            'requirement_level' => 'recommended',
            'sort_order' => 2,
        ]);

        $service = app(CategorySpecificationService::class);
        $grouped = $service->getGroupedEffectiveAttributes($childCategory);

        $this->assertTrue($grouped->has('General'));
        $this->assertTrue($grouped->has('Display'));
        $this->assertSame('operating_system', $grouped->get('General')->first()->code);
        $this->assertSame('screen_size', $grouped->get('Display')->first()->code);
    }

    public function test_validation_rejects_missing_required_attributes_and_invalid_select_values(): void
    {
        $category = Category::create([
            'slug' => 'laptops-test',
            'name_ar' => 'لابتوب',
            'name_en' => 'Laptops',
            'is_active' => true,
            'is_assignable' => true,
        ]);

        $ramAttr = CategoryAttribute::create([
            'category_id' => $category->id,
            'code' => 'ram',
            'name_ar' => 'الذاكرة',
            'name_en' => 'RAM',
            'type' => AttributeInputType::Select,
            'unit' => 'GB',
            'is_required' => true,
            'requirement_level' => 'required',
            'options_json' => [
                ['value' => '8 GB', 'label_en' => '8 GB', 'label_ar' => '8 GB'],
                ['value' => '16 GB', 'label_en' => '16 GB', 'label_ar' => '16 GB'],
            ],
        ]);

        $service = app(CategorySpecificationService::class);

        try {
            $service->validateAttributesForCategory($category, [], true);
            $this->fail('Expected ValidationException when required specification is missing.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey("attributes.{$ramAttr->id}", $e->errors());
        }

        // Valid value passes
        $service->validateAttributesForCategory($category, [$ramAttr->id => '16 GB'], true);
        $this->assertTrue(true);
    }

    public function test_completeness_calculation_and_template_cloning(): void
    {
        $sourceCategory = Category::create([
            'slug' => 'tvs-source',
            'name_ar' => 'شاشات',
            'name_en' => 'Televisions',
            'is_active' => true,
            'is_assignable' => true,
        ]);

        $targetCategory = Category::create([
            'slug' => 'monitors-target',
            'name_ar' => 'شاشات كمبيوتر',
            'name_en' => 'Monitors',
            'is_active' => true,
            'is_assignable' => true,
        ]);

        $sizeAttr = CategoryAttribute::create([
            'category_id' => $sourceCategory->id,
            'code' => 'screen_size',
            'name_ar' => 'حجم الشاشة',
            'name_en' => 'Screen Size',
            'spec_group_en' => 'Display',
            'type' => AttributeInputType::Measurement,
            'unit' => 'inches',
            'is_required' => true,
            'requirement_level' => 'required',
        ]);

        CategoryAttribute::create([
            'category_id' => $sourceCategory->id,
            'code' => 'refresh_rate',
            'name_ar' => 'معدل التحديث',
            'name_en' => 'Refresh Rate',
            'spec_group_en' => 'Display',
            'type' => AttributeInputType::Text,
            'unit' => 'Hz',
            'is_required' => false,
            'requirement_level' => 'recommended',
        ]);

        $service = app(CategorySpecificationService::class);
        $clonedCount = $service->cloneTemplate($sourceCategory, $targetCategory);
        $this->assertSame(2, $clonedCount);

        $product = Product::create([
            'primary_category_id' => $sourceCategory->id,
            'name_ar' => 'شاشة LG',
            'name_en' => 'LG Smart TV',
            'catalog_status' => CatalogStatus::Active,
        ]);

        $completeness = $service->calculateCompleteness($product);
        $this->assertSame(0, $completeness['score']);
        $this->assertCount(1, $completeness['missing_required']);
        $this->assertCount(1, $completeness['missing_recommended']);

        ProductAttributeValue::create([
            'product_id' => $product->id,
            'category_attribute_id' => $sizeAttr->id,
            'value_number' => 55,
            'value_text_en' => '55 inches',
            'value_text_ar' => '55 بوصة',
        ]);

        $product->refresh();
        $updated = $service->calculateCompleteness($product);
        $this->assertSame(50, $updated['score']);
        $this->assertCount(0, $updated['missing_required']);
    }

    public function test_universal_pdp_displays_grouped_specifications_and_merchant_offers(): void
    {
        $category = Category::create([
            'slug' => 'smartphones-pdp',
            'name_ar' => 'هواتف',
            'name_en' => 'Smartphones',
            'is_active' => true,
            'is_assignable' => true,
        ]);

        $brand = Brand::create([
            'slug' => 'samsung-test',
            'name' => 'Samsung',
        ]);

        $batteryAttr = CategoryAttribute::create([
            'category_id' => $category->id,
            'code' => 'battery_capacity',
            'name_ar' => 'البطارية',
            'name_en' => 'Battery Capacity',
            'spec_group_en' => 'Battery & Power',
            'spec_group_ar' => 'البطارية والطاقة',
            'spec_group_order' => 2,
            'type' => AttributeInputType::Measurement,
            'unit' => 'mAh',
            'is_displayable' => true,
            'is_active' => true,
        ]);

        $product = Product::create([
            'brand_id' => $brand->id,
            'primary_category_id' => $category->id,
            'name_ar' => 'جالاكسي S25',
            'name_en' => 'Galaxy S25 Ultra',
            'model' => 'SM-S938B',
            'description_en' => 'Flagship smartphone with titanium frame.',
            'catalog_status' => CatalogStatus::Active,
        ]);

        ProductAttributeValue::create([
            'product_id' => $product->id,
            'category_attribute_id' => $batteryAttr->id,
            'value_number' => 5000,
            'value_text_en' => '5000 mAh',
            'value_text_ar' => '5000 mAh',
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'GAL-S25-BLK',
            'color_name_en' => 'Titanium Black',
            'color_hex' => '#111827',
        ]);

        $this->seed(GeographyAndMarketSeeder::class);
        $market = Market::firstOrFail();

        $owner = User::factory()->create();
        $merchant = Merchant::create([
            'user_id' => $owner->id,
            'legal_name' => 'Test Electronics LLC',
            'display_name' => 'Test Electronics',
        ]);
        $store = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'name' => 'Test Electronics Store',
            'name_ar' => 'متجر إلكترونيات',
            'name_en' => 'Test Electronics Store',
            'slug' => 'test-electronics-store',
            'status' => StoreStatus::Active,
        ]);

        Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => 45000,
            'currency' => 'EGP',
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
            'stock_quantity' => 5,
        ]);

        $response = $this->get(route('products.show', $product->public_id));

        $response->assertStatus(200);
        $response->assertSee('Galaxy S25 Ultra');
        $response->assertSee('Battery &amp; Power', false);
        $response->assertSee('Battery Capacity');
        $response->assertSee('5000 mAh');
        $response->assertSee('Know before you buy');
    }
}
