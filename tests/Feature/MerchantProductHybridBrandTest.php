<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreType;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MerchantProductHybridBrandTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            GeographyAndMarketSeeder::class,
            CategoryAndBrandSeeder::class,
            StoreTypeAndCategoryAttributeSeeder::class,
        ]);

        $this->user = User::factory()->create();
        $this->user->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($this->user, new CreateMerchantData(
            displayName: 'Safari Tech',
            legalName: 'Safari Tech LLC',
            businessType: BusinessType::Retail
        ));
        $merchant->verification_status = VerificationStatus::Approved;
        $merchant->save();

        $market = Market::first() ?? Market::create([
            'public_id' => (string) Str::ulid(),
            'name_ar' => 'شارع عبد العزيز',
            'name_en' => 'Abdel Aziz Street',
            'slug' => 'abdel-aziz-street',
            'status' => 'active',
        ]);

        $mobilesStoreType = StoreType::where('slug', 'mobiles-computers')->first();

        $this->store = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'store_type_id' => $mobilesStoreType?->id,
            'public_id' => (string) Str::ulid(),
            'slug' => 'safari-tech',
            'name_ar' => 'سفاري تيك',
            'name_en' => 'Safari Tech',
            'verification_status' => StoreVerificationStatus::Verified,
            'is_active' => true,
        ]);
    }

    public function test_merchant_can_create_product_with_existing_brand_id(): void
    {
        $category = Category::where('slug', 'smartphones')->first() ?? Category::first();
        $brand = Brand::where('slug', 'samsung')->first();

        $payload = [
            'name_ar' => 'هاتف سامسونج جالاكسي إس 24',
            'name_en' => 'Samsung Galaxy S24',
            'primary_category_id' => $category->id,
            'brand_id' => $brand->id,
            'price' => 35000.00,
            'stock_quantity' => 10,
            'condition' => 'new',
            'seller_sku' => 'SAM-S24-001',
        ];

        $response = $this->actingAs($this->user)->post('/ar/merchant/products/create', $payload);

        $response->assertRedirect('/ar/merchant/products');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('products', [
            'name_ar' => 'هاتف سامسونج جالاكسي إس 24',
            'brand_id' => $brand->id,
        ]);
    }

    public function test_merchant_can_create_product_with_new_custom_brand_name(): void
    {
        $category = Category::where('slug', 'smartphones')->first() ?? Category::first();

        $payload = [
            'name_ar' => 'هاتف ريلمي 12 برو بلس',
            'name_en' => 'Realme 12 Pro Plus',
            'primary_category_id' => $category->id,
            'brand_name' => 'Realme',
            'price' => 18500.00,
            'stock_quantity' => 5,
            'condition' => 'new',
            'seller_sku' => 'RLM-12P-001',
        ];

        $response = $this->actingAs($this->user)->post('/ar/merchant/products/create', $payload);

        $response->assertRedirect('/ar/merchant/products');
        $response->assertSessionHas('success');

        // Brand should have been created
        $this->assertDatabaseHas('brands', [
            'name' => 'Realme',
            'slug' => 'realme',
        ]);

        $createdBrand = Brand::where('name', 'Realme')->first();
        $this->assertNotNull($createdBrand);

        $this->assertDatabaseHas('products', [
            'name_ar' => 'هاتف ريلمي 12 برو بلس',
            'brand_id' => $createdBrand->id,
        ]);
    }

    public function test_merchant_custom_brand_name_matching_existing_brand_avoids_duplication(): void
    {
        $category = Category::where('slug', 'smartphones')->first() ?? Category::first();
        $appleBrand = Brand::where('slug', 'apple')->first();

        // Pass 'apple' in lowercase
        $payload = [
            'name_ar' => 'أبل آيفون 15 برو ماكس',
            'name_en' => 'Apple iPhone 15 Pro Max',
            'primary_category_id' => $category->id,
            'brand_name' => 'apple',
            'price' => 65000.00,
            'stock_quantity' => 3,
            'condition' => 'new',
            'seller_sku' => 'APL-15PM-001',
        ];

        $response = $this->actingAs($this->user)->post('/ar/merchant/products/create', $payload);

        $response->assertRedirect('/ar/merchant/products');

        // No duplicate brand record with slug 'apple-1' or similar
        $this->assertEquals(1, Brand::where('slug', 'apple')->count());

        $this->assertDatabaseHas('products', [
            'name_ar' => 'أبل آيفون 15 برو ماكس',
            'brand_id' => $appleBrand->id,
        ]);
    }

    public function test_merchant_can_update_product_listing_with_custom_brand(): void
    {
        $category = Category::where('slug', 'smartphones')->first() ?? Category::first();
        $brand = Brand::where('slug', 'samsung')->first();

        // Create initial product & listing
        $payload = [
            'name_ar' => 'هاتف إنفينيكس نوت 40',
            'name_en' => 'Infinix Note 40',
            'primary_category_id' => $category->id,
            'brand_id' => $brand->id,
            'price' => 12000.00,
            'stock_quantity' => 7,
            'condition' => 'new',
            'seller_sku' => 'INF-N40-001',
        ];

        $this->actingAs($this->user)->post('/ar/merchant/products/create', $payload);

        $listing = Listing::latest()->first();
        $this->assertNotNull($listing);

        // Now update listing to custom brand 'Infinix'
        $updatePayload = [
            'store_id' => $this->store->id,
            'name_ar' => 'هاتف إنفينيكس نوت 40 برو',
            'brand_name' => 'Infinix',
            'primary_category_id' => $category->id,
            'price' => 13500.00,
            'stock_quantity' => 8,
            'condition' => 'new',
        ];

        $updateResponse = $this->actingAs($this->user)->put("/ar/merchant/products/{$listing->public_id}", $updatePayload);
        $updateResponse->assertRedirect('/ar/merchant/products');

        $this->assertDatabaseHas('brands', [
            'name' => 'Infinix',
        ]);

        $infinixBrand = Brand::where('name', 'Infinix')->first();
        $this->assertNotNull($infinixBrand);

        $this->assertDatabaseHas('products', [
            'id' => $listing->fresh()->variant->product_id,
            'brand_id' => $infinixBrand->id,
        ]);
    }

    public function test_merchant_product_creation_auto_resolves_category_and_detects_brand_from_title(): void
    {
        $samsungBrand = Brand::where('slug', 'samsung')->first();
        $this->assertNotNull($samsungBrand);

        $smartphonesCategory = Category::where('slug', 'smartphones')->first();
        $this->assertNotNull($smartphonesCategory);

        // Merchant submits form without category and without brand (fields omitted / null)
        $payload = [
            'name_ar' => 'سامسونج جالاكسي إس 24 ألترا',
            'name_en' => 'Samsung Galaxy S24 Ultra',
            'price' => 45000.00,
            'stock_quantity' => 5,
            'condition' => 'new',
            'seller_sku' => 'SAM-S24U-AUTO',
        ];

        $response = $this->actingAs($this->user)->post('/ar/merchant/products/create', $payload);

        $response->assertRedirect('/ar/merchant/products');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('products', [
            'name_ar' => 'سامسونج جالاكسي إس 24 ألترا',
            'primary_category_id' => $smartphonesCategory->id,
            'brand_id' => $samsungBrand->id,
        ]);
    }

    public function test_merchant_product_creation_with_unrecognized_brand_leaves_brand_null_for_moderation(): void
    {
        $smartphonesCategory = Category::where('slug', 'smartphones')->first();

        // Merchant submits phone with completely unknown brand name
        $payload = [
            'name_ar' => 'هاتف محمول تجريبي فريد من نوعه X90',
            'name_en' => 'Unique Prototype Unknown Mobile Phone X90',
            'price' => 8000.00,
            'stock_quantity' => 2,
            'condition' => 'new',
            'seller_sku' => 'PROTO-X90',
        ];

        $response = $this->actingAs($this->user)->post('/ar/merchant/products/create', $payload);

        $response->assertRedirect('/ar/merchant/products');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('products', [
            'name_ar' => 'هاتف محمول تجريبي فريد من نوعه X90',
            'primary_category_id' => $smartphonesCategory->id,
            'brand_id' => null,
        ]);
    }
}
