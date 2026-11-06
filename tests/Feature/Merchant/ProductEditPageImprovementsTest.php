<?php

namespace Tests\Feature\Merchant;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryAttribute;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAttributeValue;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ProductCondition;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductEditPageImprovementsTest extends TestCase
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

    private function createMerchantWithStore(string $merchantName = 'Demo Merchant', string $storeName = 'فرع شارع عبد العزيز'): array
    {
        $user = User::factory()->create(['name' => $merchantName]);
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: $merchantName,
            legalName: $merchantName.' LLC',
            businessType: BusinessType::Retail
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $market = Market::where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: $storeName,
            addressText: 'شارع عبد العزيز، وسط البلد'
        ));
        $store->update(['verification_status' => StoreVerificationStatus::Verified]);

        return [$user, $merchant, $store];
    }

    public function test_catalog_search_shows_no_results_on_empty_query_and_searches_by_brand_model_gtin(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();

        $category = Category::where('slug', 'smartphones')->firstOrFail();
        $brand = Brand::where('name', 'Samsung')->first() ?? Brand::create(['name' => 'Samsung', 'slug' => 'samsung']);

        $product = Product::create([
            'name_ar' => 'سامسونج جالاكسي A55 5G سعة 256 جيجابايت',
            'name_en' => 'Samsung Galaxy A55 5G 256GB',
            'model' => 'SM-A556E-TEST',
            'brand_id' => $brand->id,
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
            'colors' => [
                ['name' => 'Ice Blue', 'hex' => '#A0C4E2'],
                ['name' => 'Phantom Black', 'hex' => '#1E293B'],
            ],
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'SAM-A556E-TEST-256',
            'gtin' => '9906095384999',
            'option_signature' => '256gb-iceblue-test',
            'status' => 'active',
        ]);

        // Blank query should return empty array
        $emptyRes = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->getJson('/merchant/products/catalog-search?q=');
        $emptyRes->assertStatus(200);
        $emptyRes->assertJson(['products' => []]);

        // Search by Brand name
        $brandRes = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->getJson('/merchant/products/catalog-search?q=Samsung');
        $brandRes->assertStatus(200);
        $brandRes->assertJsonFragment(['model' => 'SM-A556E-TEST']);
        $brandRes->assertJsonFragment(['brand' => 'Samsung']);

        // Search by Model
        $modelRes = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->getJson('/merchant/products/catalog-search?q=SM-A556E-TEST');
        $modelRes->assertStatus(200);
        $modelRes->assertJsonFragment(['model' => 'SM-A556E-TEST']);

        // Search by GTIN / Barcode
        $gtinRes = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->getJson('/merchant/products/catalog-search?q=9906095384999');
        $gtinRes->assertStatus(200);
        $gtinRes->assertJsonFragment(['gtin' => '9906095384999']);
    }

    public function test_claim_action_immediately_associates_catalog_product_with_store_and_prevents_duplicates(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();

        $category = Category::where('slug', 'smartphones')->firstOrFail();
        $product = Product::create([
            'name_ar' => 'هاتف ذكي للتجربة',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'TEST-SKU-001',
            'option_signature' => 'standard',
            'status' => 'active',
        ]);

        // 1-Click quick claim with minimal input
        $claimRes = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->postJson('/merchant/products/claim', [
                'product_variant_id' => $variant->id,
            ]);

        $claimRes->assertStatus(200);
        $claimRes->assertJson(['success' => true]);

        $this->assertDatabaseHas('listings', [
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
        ]);

        // Attempting to claim the same product again in the same store should be rejected
        $duplicateRes = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->postJson('/merchant/products/claim', [
                'product_variant_id' => $variant->id,
            ]);

        $duplicateRes->assertStatus(422);
        $duplicateRes->assertJson(['success' => false]);
    }

    public function test_product_colors_stored_as_json_array_and_restored_with_visual_swatches(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();

        $category = Category::where('slug', 'smartphones')->firstOrFail();
        $product = Product::create([
            'name_ar' => 'سامسونج جالاكسي A55 5G',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
            'created_by' => $user->id,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'SAM-A55',
            'option_signature' => 'standard',
            'status' => 'active',
        ]);
        $listing = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => 45000.00,
            'stock_quantity' => 10,
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
        ]);

        // Update with multiple colors in JSON format (including Pink!)
        $updateData = [
            'store_id' => $store->id,
            'name_ar' => 'سامسونج جالاكسي A55 5G مع الألوان',
            'price' => 46000.00,
            'stock_quantity' => 8,
            'condition' => 'new',
            'colors' => json_encode([
                ['name' => 'Soft Pink', 'hex' => '#F472B6'],
                ['name' => 'Ice Blue', 'hex' => '#A0C4E2'],
                ['name' => 'Phantom Black', 'hex' => '#1E293B'],
            ]),
        ];

        $response = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->put("/merchant/products/{$listing->public_id}", $updateData);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect('/merchant/products');

        $product->refresh();
        $this->assertIsArray($product->colors);
        $this->assertCount(3, $product->colors);
        $this->assertEquals('Soft Pink', $product->colors[0]['name']);
        $this->assertEquals('#F472B6', $product->colors[0]['hex']);

        // Check that GET edit page restores the colors into visual swatches
        $editPageRes = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->get("/merchant/products/{$listing->public_id}/edit");

        $editPageRes->assertStatus(200);
        $editPageRes->assertSee('#F472B6');
        $editPageRes->assertSee('Soft Pink');
        $editPageRes->assertSee('#A0C4E2');
    }

    public function test_dynamic_specifications_populate_schema_and_restore_saved_values(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();

        $category = Category::where('slug', 'smartphones')->firstOrFail();
        $screenSizeAttr = CategoryAttribute::where('category_id', $category->id)->where('code', 'screen_size')->first()
            ?? CategoryAttribute::create([
                'category_id' => $category->id,
                'name_ar' => 'حجم الشاشة',
                'name_en' => 'Screen Size',
                'code' => 'screen_size',
                'type' => 'number',
                'unit' => 'inch',
            ]);

        $product = Product::create([
            'name_ar' => 'هاتف بمواصفات',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
            'created_by' => $user->id,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'SPEC-PHONE-1',
            'option_signature' => 'standard',
            'status' => 'active',
        ]);
        $listing = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => 20000.00,
            'stock_quantity' => 3,
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
        ]);

        // Save a specification value
        ProductAttributeValue::create([
            'product_id' => $product->id,
            'category_attribute_id' => $screenSizeAttr->id,
            'value_number' => 6.7,
            'value_text_en' => '6.7 inch',
            'value_text_ar' => '6.7 بوصة',
        ]);

        // The edit page should populate the field and restore 6.7
        $editRes = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->get("/ar/merchant/products/{$listing->public_id}/edit");

        $editRes->assertStatus(200);
        $editRes->assertSee('حجم الشاشة');
        $editRes->assertSee('value="6.7"', false);
    }

    public function test_create_page_does_not_dump_products_before_searching(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();

        // Create several active catalog products
        $cat = Category::where('slug', 'smartphones')->firstOrFail();
        for ($i = 1; $i <= 5; $i++) {
            Product::create([
                'name_ar' => "منتج تجريبي رقم {$i}",
                'primary_category_id' => $cat->id,
                'catalog_status' => CatalogStatus::Active,
            ]);
        }

        // On initial page load without query, no products should be dumped
        $res = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->get('/ar/merchant/products/create');

        $res->assertStatus(200);
        $res->assertDontSee('منتج تجريبي رقم 1');
        $res->assertSee('ابدأ بكتابة كود الباركود');
    }
}
