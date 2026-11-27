<?php

namespace Tests\Feature;

use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Services\StoreCatalogService;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Enums\ProductCondition;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingMedia;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\MerchantStatus;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\City;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\MarketplaceSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MarketplaceDynamicContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_marketplace_seeder_runs_successfully(): void
    {
        $this->seed([
            RolesAndPermissionsSeeder::class,
            GeographyAndMarketSeeder::class,
            CategoryAndBrandSeeder::class,
            StoreTypeAndCategoryAttributeSeeder::class,
            MarketplaceSeeder::class,
        ]);

        $this->assertDatabaseHas('merchants', [
            'display_name' => 'تك هب للإلكترونيات (Tech Hub Electronics)',
            'verification_status' => VerificationStatus::Approved,
            'status' => MerchantStatus::Active,
        ]);

        $this->assertDatabaseHas('stores', [
            'slug' => 'tech-hub-abdel-aziz',
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);

        $this->assertGreaterThanOrEqual(50, Product::query()->count());
        $this->assertGreaterThanOrEqual(100, Listing::query()->count());
        $this->assertGreaterThanOrEqual(15, Listing::query()->where('status', ListingStatus::Active)->count());
    }

    public function test_storefront_homepage_renders_dynamic_listings_and_brands(): void
    {
        $gov = Governorate::create([
            'name_ar' => 'القاهرة',
            'name_en' => 'Cairo',
            'code' => 'CAI',
        ]);

        $city = City::create([
            'governorate_id' => $gov->id,
            'name_ar' => 'وسط البلد',
            'name_en' => 'Downtown',
        ]);

        $market = Market::create([
            'public_id' => (string) Str::ulid(),
            'city_id' => $city->id,
            'name_ar' => 'شارع عبد العزيز',
            'name_en' => 'Abdel Aziz Street',
            'slug' => 'abdel-aziz-street',
            'status' => 'active',
        ]);

        $merchant = Merchant::create([
            'public_id' => (string) Str::ulid(),
            'display_name' => 'متجر القاهرة للتقنية',
            'legal_name' => 'شركة القاهرة للتقنية',
            'business_type' => BusinessType::Retail,
            'verification_status' => VerificationStatus::Approved,
            'status' => MerchantStatus::Active,
        ]);

        $store = Store::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'governorate_id' => $gov->id,
            'city_id' => $city->id,
            'name_ar' => 'معرض عبد العزيز التقني',
            'name_en' => 'Abdel Aziz Tech Expo',
            'slug' => 'abdel-aziz-tech-expo',
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
            'visibility' => StoreVisibility::Public,
        ]);

        $brand = Brand::create([
            'name' => 'DynamicTech',
            'slug' => 'dynamic-tech',
        ]);

        $category = Category::create([
            'name_ar' => 'إلكترونيات ديناميكية',
            'name_en' => 'Dynamic Electronics',
            'slug' => 'electronics',
            'is_active' => true,
        ]);

        $product = Product::create([
            'public_id' => (string) Str::ulid(),
            'brand_id' => $brand->id,
            'primary_category_id' => $category->id,
            'name_ar' => 'شاشة الترا كيو ليد الذكية',
            'name_en' => 'Ultra QLED Smart Display 75',
            'model' => 'UQ-75-PRO',
            'catalog_status' => CatalogStatus::Active,
        ]);

        $variant = ProductVariant::create([
            'public_id' => (string) Str::ulid(),
            'product_id' => $product->id,
            'canonical_sku' => 'UQ-75-BLK',
            'option_signature' => 'size:75',
            'status' => 'active',
        ]);

        $listing = Listing::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'seller_sku' => 'EXP-UQ75',
            'price' => 29999,
            'compare_at_price' => 38000,
            'currency' => 'EGP',
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
            'stock_quantity' => 15,
        ]);

        $response = $this->get('/ar/store');

        $response->assertStatus(200);
        $response->assertSee('شاشة الترا كيو ليد الذكية');
        $response->assertSee('DynamicTech');
        $response->assertSee('معرض عبد العزيز التقني');
        $response->assertSee('شارع عبد العزيز');
        $response->assertSee('29,999');
        $response->assertSee('38,000');
    }

    private function createTestMarket(): Market
    {
        $gov = Governorate::firstOrCreate(
            ['code' => 'CAI'],
            ['name_ar' => 'القاهرة', 'name_en' => 'Cairo']
        );

        $city = City::firstOrCreate(
            ['governorate_id' => $gov->id, 'name_en' => 'Downtown'],
            ['name_ar' => 'وسط البلد']
        );

        return Market::firstOrCreate(
            ['slug' => 'abdel-aziz-street'],
            [
                'public_id' => (string) Str::ulid(),
                'city_id' => $city->id,
                'name_ar' => 'شارع عبد العزيز',
                'name_en' => 'Abdel Aziz Street',
                'status' => 'active',
            ]
        );
    }

    public function test_store_catalog_service_queries_real_database_categories_and_active_item_counts(): void
    {
        $market = $this->createTestMarket();

        $parentCat = Category::create([
            'name_ar' => 'أجهزة إلكترونية',
            'name_en' => 'Electronic Devices',
            'slug' => 'electronic-devices',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $subCat = Category::create([
            'parent_id' => $parentCat->id,
            'name_ar' => 'هواتف وأجهزة لوحية',
            'name_en' => 'Phones and Tablets',
            'slug' => 'phones-and-tablets',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $brand = Brand::create(['name' => 'ApexBrand', 'slug' => 'apex-brand']);

        $product = Product::create([
            'public_id' => (string) Str::ulid(),
            'brand_id' => $brand->id,
            'primary_category_id' => $subCat->id,
            'name_ar' => 'هاتف إيبكس برو',
            'name_en' => 'Apex Phone Pro',
            'model' => 'AP-01',
            'catalog_status' => CatalogStatus::Active,
        ]);

        $variant = ProductVariant::create([
            'public_id' => (string) Str::ulid(),
            'product_id' => $product->id,
            'canonical_sku' => 'AP-PRO-BLK',
            'option_signature' => 'color:black',
            'status' => 'active',
        ]);

        $merchant = Merchant::create([
            'public_id' => (string) Str::ulid(),
            'display_name' => 'تاجر الهواتف',
            'business_type' => BusinessType::Retail,
            'status' => MerchantStatus::Active,
        ]);

        $store = Store::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'name_ar' => 'محل إيبكس الرسمي',
            'name_en' => 'Apex Official Shop',
            'slug' => 'apex-official-shop',
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
            'visibility' => StoreVisibility::Public,
        ]);

        Listing::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'seller_sku' => 'AP-SKU-1',
            'price' => 15000,
            'currency' => 'EGP',
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
            'stock_quantity' => 10,
        ]);

        $service = app(StoreCatalogService::class);
        $categories = $service->getAllCategories();

        $this->assertArrayHasKey('electronic-devices', $categories);
        $this->assertEquals(1, $categories['electronic-devices']['item_count']);
        $this->assertArrayHasKey('phones-and-tablets', $categories['electronic-devices']['subcategories']);
        $this->assertEquals(1, $categories['electronic-devices']['subcategories']['phones-and-tablets']['item_count']);

        $resolvedSub = $service->getSubcategory('electronic-devices', 'phones-and-tablets');
        $this->assertNotNull($resolvedSub);
        $this->assertEquals('Phones and Tablets', $resolvedSub['name']);
        $this->assertEquals(1, $resolvedSub['item_count']);
    }

    public function test_store_catalog_service_queries_real_database_products_with_live_counter_offers(): void
    {
        $market = $this->createTestMarket();

        $category = Category::create([
            'name_ar' => 'أجهزة ذكية',
            'name_en' => 'Smart Devices',
            'slug' => 'smart-devices',
            'is_active' => true,
        ]);

        $brand = Brand::create(['name' => 'NovaTech', 'slug' => 'nova-tech']);

        $product = Product::create([
            'public_id' => (string) Str::ulid(),
            'brand_id' => $brand->id,
            'primary_category_id' => $category->id,
            'name_ar' => 'سماعات نوفا اللاسلكية',
            'name_en' => 'Nova Wireless Earbuds ANC',
            'model' => 'NV-EAR-1',
            'catalog_status' => CatalogStatus::Active,
        ]);

        $variant = ProductVariant::create([
            'public_id' => (string) Str::ulid(),
            'product_id' => $product->id,
            'canonical_sku' => 'NV-EAR-BLK',
            'status' => 'active',
        ]);

        $merchant = Merchant::create([
            'public_id' => (string) Str::ulid(),
            'display_name' => 'موزع نوفا',
            'business_type' => BusinessType::Retail,
            'status' => MerchantStatus::Active,
        ]);

        $store = Store::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'name_ar' => 'نوفا ستور',
            'name_en' => 'Nova Store',
            'slug' => 'nova-store',
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
            'visibility' => StoreVisibility::Public,
        ]);

        $listing = Listing::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'seller_sku' => 'NV-EAR-01',
            'price' => 2500,
            'compare_at_price' => 3000,
            'currency' => 'EGP',
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
            'stock_quantity' => 25,
        ]);

        ListingMedia::create([
            'listing_id' => $listing->id,
            'object_key' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e',
            'sort_order' => 1,
        ]);

        $service = app(StoreCatalogService::class);
        $results = $service->getProducts(['q' => 'Nova Wireless Earbuds']);

        $this->assertEquals(1, $results['total']);
        $first = $results['products'][0];
        $this->assertEquals($product->public_id, $first['public_id']);
        $this->assertEquals($listing->public_id, $first['listing_id']);
        $this->assertEquals(2500.0, (float) $first['price']);
        $this->assertEquals(3000.0, (float) $first['original_price']);
        $this->assertEquals(17, $first['discount_pct']);
        $this->assertEquals('Nova Store', $first['store_name']);
        $this->assertTrue($first['in_stock']);

        // Check facets
        $facets = $service->getFacets(categorySlug: 'smart-devices');
        $this->assertArrayHasKey('NovaTech', $facets['brands']);
        $this->assertEquals(1, $facets['brands']['NovaTech']);
        $this->assertEquals(2500, $facets['min_price']);
        $this->assertEquals(2500, $facets['max_price']);
    }

    public function test_storefront_categories_and_subcategories_pages_render_live_database_data(): void
    {
        $market = $this->createTestMarket();

        $cat = Category::create([
            'name_ar' => 'أجهزة منزلية حية',
            'name_en' => 'Live Appliances',
            'slug' => 'live-appliances',
            'is_active' => true,
        ]);

        $sub = Category::create([
            'parent_id' => $cat->id,
            'name_ar' => 'أفران وميكروويف',
            'name_en' => 'Ovens and Microwaves',
            'slug' => 'ovens-and-microwaves',
            'is_active' => true,
        ]);

        $brand = Brand::create(['name' => 'OvenCo', 'slug' => 'oven-co']);

        $product = Product::create([
            'public_id' => (string) Str::ulid(),
            'brand_id' => $brand->id,
            'primary_category_id' => $sub->id,
            'name_ar' => 'ميكروويف أوفر كويل 30 لتر',
            'name_en' => 'OvenCo Microwave 30L Digital',
            'model' => 'OC-MW-30',
            'catalog_status' => CatalogStatus::Active,
        ]);

        $variant = ProductVariant::create([
            'public_id' => (string) Str::ulid(),
            'product_id' => $product->id,
            'canonical_sku' => 'OC-MW-30-SLV',
            'status' => 'active',
        ]);

        $merchant = Merchant::create([
            'public_id' => (string) Str::ulid(),
            'display_name' => 'معرض الأجهزة',
            'business_type' => BusinessType::Retail,
            'status' => MerchantStatus::Active,
        ]);

        $store = Store::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'name_ar' => 'محل الأجهزة الفاخرة',
            'name_en' => 'Deluxe Appliance Store',
            'slug' => 'deluxe-appliance-store',
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
            'visibility' => StoreVisibility::Public,
        ]);

        Listing::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'seller_sku' => 'OC-MW-30',
            'price' => 6400,
            'currency' => 'EGP',
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
            'stock_quantity' => 8,
        ]);

        // 1. Check category hub
        $catResponse = $this->get(route('categories.show', ['category' => 'live-appliances']));
        $catResponse->assertStatus(200);
        $catResponse->assertSee('Live Appliances');
        $catResponse->assertSee('Ovens and Microwaves');

        // 2. Check subcategory product listing
        $subResponse = $this->get(route('categories.subcategory', [
            'category' => 'live-appliances',
            'subcategory' => 'ovens-and-microwaves',
        ]));
        $subResponse->assertStatus(200);
        $subResponse->assertSee('OvenCo Microwave 30L Digital');
        $subResponse->assertSee('6,400');
        $subResponse->assertSee('OvenCo');
        $subResponse->assertSee('Deluxe Appliance Store');
    }
}
