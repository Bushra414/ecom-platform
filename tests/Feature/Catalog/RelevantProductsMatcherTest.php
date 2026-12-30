<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Enums\AttributeInputType;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAttributeValue;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\ProductNormalizer;
use App\Modules\Catalog\Services\RelevantProductsMatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelevantProductsMatcherTest extends TestCase
{
    use RefreshDatabase;

    public function test_normalizer_handles_units_arabic_variants_and_brands(): void
    {
        $normalizer = new ProductNormalizer;

        $this->assertSame('samsung', $normalizer->normalizeBrand('سامسونج'));
        $this->assertSame('256gb', trim($normalizer->normalizeUnits('256 GB')));
        $this->assertSame('8gb', trim($normalizer->normalizeUnits('8 GB RAM')));
        $this->assertSame('sms928b', $normalizer->normalizeModel('SM-S928B'));
        $this->assertGreaterThan(
            0.9,
            $normalizer->tokenSimilarity('Ultra S24 Galaxy Samsung', 'Samsung Galaxy S24 Ultra')
        );
    }

    public function test_matcher_returns_strong_match_on_gtin_and_downgrades_on_conflicting_identity_specs(): void
    {
        $category = Category::create([
            'slug' => 'smartphones-matcher-test',
            'name_ar' => 'الهواتف الذكية',
            'name_en' => 'Smartphones',
            'is_active' => true,
            'is_assignable' => true,
        ]);
        $brand = Brand::create(['name' => 'Samsung', 'slug' => 'samsung']);

        $storageAttr = CategoryAttribute::create([
            'category_id' => $category->id,
            'code' => 'storage',
            'name_ar' => 'السعة',
            'name_en' => 'Storage',
            'type' => AttributeInputType::Text,
            'is_identity_attribute' => true,
            'is_active' => true,
        ]);

        $product = Product::create([
            'brand_id' => $brand->id,
            'primary_category_id' => $category->id,
            'name_ar' => 'سامسونج جالاكسي S24 ألترا',
            'name_en' => 'Samsung Galaxy S24 Ultra',
            'model' => 'SM-S928B',
            'catalog_status' => CatalogStatus::Active,
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'gtin' => '8806095309613',
            'option_signature' => 'standard',
            'status' => 'active',
        ]);

        ProductAttributeValue::create([
            'product_id' => $product->id,
            'category_attribute_id' => $storageAttr->id,
            'value_text_en' => '256GB',
            'value_text_ar' => '256GB',
        ]);

        $matcher = app(RelevantProductsMatcher::class);

        // 1. Exact GTIN + compatible storage -> strong
        $strong = $matcher->match([
            'name_en' => 'Samsung Galaxy S24 Ultra',
            'brand' => 'Samsung',
            'model' => 'SM-S928B',
            'gtin' => '8806095309613',
            'specifications' => ['storage' => '256 GB'],
        ], $category);
        $this->assertSame('strong', $strong['status']);
        $this->assertTrue($strong['candidates'][0]['gtin_matches']);

        // 2. Conflicting storage (512GB vs 256GB) -> NEVER strong
        $conflict = $matcher->match([
            'name_en' => 'Samsung Galaxy S24 Ultra',
            'brand' => 'Samsung',
            'model' => 'SM-S928B',
            'specifications' => ['storage' => '512GB'],
        ], $category);
        $this->assertSame('possible', $conflict['status']);
        $this->assertNotEmpty($conflict['candidates'][0]['conflicts']);

        // 3. Different explicit model numbers (even with very similar name) -> disqualified (none)
        $diffModel = $matcher->match([
            'name_en' => 'Samsung Galaxy A55 5G 256GB',
            'brand' => 'Samsung',
            'model' => 'SM-A155F',
        ], $category);
        $this->assertSame('none', $diffModel['status']);
        $this->assertEmpty($diffModel['candidates']);

        // 4. Unrelated product -> none
        $none = $matcher->match([
            'name_en' => 'Wooden Kitchen Chair Classic',
            'brand' => 'LocalWood',
            'model' => 'WC-99',
        ], $category);
        $this->assertSame('none', $none['status']);
    }
}
