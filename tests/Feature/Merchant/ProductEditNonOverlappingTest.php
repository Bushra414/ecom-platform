<?php

namespace Tests\Feature\Merchant;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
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

class ProductEditNonOverlappingTest extends TestCase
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

    private function createMerchantWithStore(string $merchantName = 'Tarek Merchant', string $storeName = 'فرع العتبة'): array
    {
        $user = User::factory()->create(['name' => $merchantName]);
        $user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($user, new CreateMerchantData(
            displayName: $merchantName,
            legalName: $merchantName.' Co.',
            businessType: BusinessType::Retail
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $market = Market::where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: $storeName,
            addressText: 'شارع عبد العزيز'
        ));
        $store->update(['verification_status' => StoreVerificationStatus::Verified]);

        return [$user, $merchant, $store];
    }

    public function test_merchant_can_access_edit_form_and_view_color_presets_and_specs(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();

        $category = Category::where('slug', 'smartphones')->firstOrFail();
        $product = Product::create([
            'name_ar' => 'سامسونج جالاكسي A55 5G',
            'name_en' => 'Samsung Galaxy A55 5G',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'SM-A556E-256',
            'option_signature' => '256gb-iceblue',
            'color_name_ar' => 'سماوي ثلجي',
            'color_name_en' => 'Ice Blue',
            'color_hex' => '#A0C4E2',
            'status' => 'active',
        ]);
        $listing = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => 48488.00,
            'stock_quantity' => 5,
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
        ]);

        $response = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->get("/merchant/products/{$listing->public_id}/edit");

        $response->assertStatus(200);
        $response->assertSee('سامسونج جالاكسي A55 5G');
        $response->assertSee('سماوي ثلجي');
        $response->assertSee('#A0C4E2');
        // Preset retail colors including pink & rose gold
        $response->assertSee('وردي ناعم');
        $response->assertSee('وردي ذهبي');
        $response->assertSee('وردي فاقع');
    }

    public function test_merchant_can_edit_own_exclusive_product_details_and_colors_in_place(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore('Karim Owner', 'محل كريم للتقنية');

        $category = Category::where('slug', 'smartphones')->firstOrFail();
        $brand = Brand::first();

        // Merchant created this provisional product exclusively
        $product = Product::create([
            'name_ar' => 'هاتف محلي حصري',
            'name_en' => 'Exclusive Phone',
            'primary_category_id' => $category->id,
            'brand_id' => $brand?->id,
            'catalog_status' => CatalogStatus::Provisional,
            'created_by' => $user->id,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'EXC-001',
            'option_signature' => 'black-128',
            'color_name_ar' => 'أسود',
            'color_hex' => '#000000',
            'status' => 'active',
        ]);
        $listing = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => 15000.00,
            'stock_quantity' => 10,
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
        ]);

        // Edit product title, condition, and color to pink (#EC4899)
        $response = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->put("/merchant/products/{$listing->public_id}", [
                'store_id' => $store->id,
                'name_ar' => 'هاتف محلي حصري - إصدار وردي',
                'name_en' => 'Exclusive Phone - Pink Edition',
                'model' => 'EXC-PINK',
                'color_name_ar' => 'وردي فاقع',
                'color_name_en' => 'Vibrant Pink',
                'color_hex' => '#EC4899',
                'price' => 16500.00,
                'stock_quantity' => 8,
                'condition' => 'new',
                'seller_sku' => 'EXC-PINK-01',
            ]);

        $response->assertRedirect('/merchant/products');

        // Assert Product was updated in place (no unnecessary fork because it's exclusive)
        $this->assertEquals('هاتف محلي حصري - إصدار وردي', $product->fresh()->name_ar);
        $this->assertEquals('EXC-PINK', $product->fresh()->model);

        // Assert Variant color was updated
        $updatedVariant = $variant->fresh();
        $this->assertEquals('#EC4899', $updatedVariant->color_hex);
        $this->assertEquals('وردي فاقع', $updatedVariant->color_name_ar);

        // Assert Listing was updated
        $this->assertEquals(16500.00, $listing->fresh()->price);
        $this->assertEquals(8, $listing->fresh()->stock_quantity);
    }

    public function test_editing_shared_product_with_existing_gtin_does_not_violate_unique_constraint(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();

        // Seeded canonical variant with GTIN 195949038291 (iPhone 15 Pro)
        $seededVariant = ProductVariant::where('gtin', '195949038291')->firstOrFail();

        $listing = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $seededVariant->id,
            'price' => 52000.00,
            'stock_quantity' => 5,
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
        ]);

        // Submit edit with colors changed and pre-filled GTIN 195949038291
        $response = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->put("/merchant/products/{$listing->public_id}", [
                'store_id' => $store->id,
                'name_ar' => 'آيفون 15 برو - إصدار أزرق ثلجي',
                'gtin' => '195949038291',
                'color_name_ar' => 'سماوي ثلجي',
                'color_name_en' => 'Ice Blue',
                'color_hex' => '#A0C4E2',
                'price' => 53000.00,
                'stock_quantity' => 4,
                'condition' => 'new',
                'seller_sku' => 'APL-IP15P-ICE',
            ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect('/merchant/products');

        // Verify the original seeded variant still owns GTIN 195949038291
        $this->assertEquals('195949038291', $seededVariant->fresh()->gtin);

        // Verify the forked listing now has the new variant and color
        $forkedListing = $listing->fresh();
        $this->assertNotEquals($seededVariant->id, $forkedListing->product_variant_id);
        $this->assertEquals('#A0C4E2', $forkedListing->variant->color_hex);
        $this->assertNull($forkedListing->variant->gtin); // GTIN safely nulled on fork to prevent collision
    }

    public function test_merchant_editing_shared_product_forks_without_affecting_other_stores(): void
    {
        // Store A
        [$userA, $merchantA, $storeA] = $this->createMerchantWithStore('Store A Merchant', 'محل فرع العتبة');
        // Store B
        [$userB, $merchantB, $storeB] = $this->createMerchantWithStore('Store B Merchant', 'محل فرع البستان');

        $category = Category::where('slug', 'smartphones')->firstOrFail();

        // Global shared canonical product
        $sharedProduct = Product::create([
            'name_ar' => 'سامسونج جالاكسي A55 5G الأصلي',
            'name_en' => 'Samsung Galaxy A55 5G Original',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
            'created_by' => null, // Global catalog
        ]);
        $sharedVariant = ProductVariant::create([
            'product_id' => $sharedProduct->id,
            'canonical_sku' => 'SM-A55-GLOBAL',
            'option_signature' => 'standard',
            'color_name_ar' => 'أسود فانتوم',
            'color_hex' => '#1E293B',
            'status' => 'active',
        ]);

        // Both stores list the exact same shared product variant
        $listingA = Listing::create([
            'merchant_id' => $merchantA->id,
            'store_id' => $storeA->id,
            'product_variant_id' => $sharedVariant->id,
            'price' => 48000.00,
            'stock_quantity' => 10,
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
        ]);
        $listingB = Listing::create([
            'merchant_id' => $merchantB->id,
            'store_id' => $storeB->id,
            'product_variant_id' => $sharedVariant->id,
            'price' => 48500.00,
            'stock_quantity' => 4,
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
        ]);

        // Merchant A edits product details: changes title, adds Rose Gold pink color (#B76E79)
        $response = $this->actingAs($userA)
            ->withSession(['active_store_id' => $storeA->id])
            ->put("/merchant/products/{$listingA->public_id}", [
                'store_id' => $storeA->id,
                'name_ar' => 'سامسونج جالاكسي A55 5G - نسخة العتبة الخاصة',
                'name_en' => 'Samsung Galaxy A55 5G - Special Edition',
                'model' => 'SM-A55-CUSTOM',
                'color_name_ar' => 'وردي ذهبي',
                'color_name_en' => 'Rose Gold',
                'color_hex' => '#B76E79',
                'price' => 49000.00,
                'stock_quantity' => 7,
                'condition' => 'new',
                'seller_sku' => 'ATB-A55-ROSE',
            ]);

        $response->assertRedirect('/merchant/products');

        // CRITICAL ASSERTION: The original shared product must remain completely UNTOUCHED for Store B!
        $sharedProductFresh = $sharedProduct->fresh();
        $this->assertEquals('سامسونج جالاكسي A55 5G الأصلي', $sharedProductFresh->name_ar);
        $this->assertEquals(CatalogStatus::Active, $sharedProductFresh->catalog_status);

        // Store B's listing remains linked to the original shared variant
        $listingBFresh = $listingB->fresh();
        $this->assertEquals($sharedVariant->id, $listingBFresh->product_variant_id);
        $this->assertEquals(48500.00, $listingBFresh->price);
        $this->assertEquals('#1E293B', $listingBFresh->variant->color_hex);

        // Store A's listing has been safely forked without overlapping Store B!
        $listingAFresh = $listingA->fresh();
        $this->assertNotEquals($sharedVariant->id, $listingAFresh->product_variant_id);
        $this->assertEquals('#B76E79', $listingAFresh->variant->color_hex);
        $this->assertEquals('وردي ذهبي', $listingAFresh->variant->color_name_ar);
        $this->assertEquals('سامسونج جالاكسي A55 5G - نسخة العتبة الخاصة', $listingAFresh->variant->product->name_ar);
        $this->assertEquals(49000.00, $listingAFresh->price);
    }

    public function test_color_hex_code_validation_rejects_invalid_hex_and_accepts_valid_hex(): void
    {
        [$user, $merchant, $store] = $this->createMerchantWithStore();

        $category = Category::where('slug', 'smartphones')->firstOrFail();
        $product = Product::create([
            'name_ar' => 'هاتف اختبار الـ HEX',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'status' => 'active',
        ]);
        $listing = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => 5000.00,
            'stock_quantity' => 2,
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
        ]);

        // Invalid HEX code (e.g. not beginning with # or invalid characters)
        $responseInvalid = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->put("/merchant/products/{$listing->public_id}", [
                'store_id' => $store->id,
                'price' => 5000,
                'stock_quantity' => 2,
                'condition' => 'new',
                'color_hex' => 'invalid-hex-code',
            ]);

        $responseInvalid->assertSessionHasErrors(['color_hex']);

        // Valid HEX code (e.g. #EC4899)
        $responseValid = $this->actingAs($user)
            ->withSession(['active_store_id' => $store->id])
            ->put("/merchant/products/{$listing->public_id}", [
                'store_id' => $store->id,
                'price' => 5200,
                'stock_quantity' => 3,
                'condition' => 'new',
                'color_hex' => '#EC4899',
                'color_name_ar' => 'وردي',
            ]);

        $responseValid->assertSessionHasNoErrors();
        $this->assertEquals('#EC4899', $listing->fresh()->variant->color_hex);
    }

    public function test_updating_only_commercial_offer_preserves_shared_variant_without_fork(): void
    {
        [$userA, $merchantA, $storeA] = $this->createMerchantWithStore('Store 1', 'فرع 1');
        [$userB, $merchantB, $storeB] = $this->createMerchantWithStore('Store 2', 'فرع 2');

        $category = Category::where('slug', 'smartphones')->firstOrFail();
        $sharedProduct = Product::create([
            'name_ar' => 'شاشة ال جي 55 بوصة',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
        ]);
        $sharedVariant = ProductVariant::create([
            'product_id' => $sharedProduct->id,
            'status' => 'active',
        ]);
        $listingA = Listing::create([
            'merchant_id' => $merchantA->id,
            'store_id' => $storeA->id,
            'product_variant_id' => $sharedVariant->id,
            'price' => 25000.00,
            'stock_quantity' => 5,
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
        ]);
        Listing::create([
            'merchant_id' => $merchantB->id,
            'store_id' => $storeB->id,
            'product_variant_id' => $sharedVariant->id,
            'price' => 26000.00,
            'stock_quantity' => 2,
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
        ]);

        // Merchant only changes price and stock (NO product or color changes)
        $response = $this->actingAs($userA)
            ->withSession(['active_store_id' => $storeA->id])
            ->put("/merchant/products/{$listingA->public_id}", [
                'store_id' => $storeA->id,
                'name_ar' => 'شاشة ال جي 55 بوصة', // Same name
                'price' => 24500.00,
                'stock_quantity' => 9,
                'condition' => 'new',
            ]);

        $response->assertSessionHasNoErrors();
        // Since product specs didn't change, variant ID remains the same
        $this->assertEquals($sharedVariant->id, $listingA->fresh()->product_variant_id);
        $this->assertEquals(24500.00, $listingA->fresh()->price);
        $this->assertEquals(9, $listingA->fresh()->stock_quantity);
    }
}
