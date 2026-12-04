<?php

namespace Tests\Feature\Store;

use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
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
use App\Modules\Stores\Services\ShoppingModeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ShoppingModeTest extends TestCase
{
    use RefreshDatabase;

    private Governorate $governorate;

    private City $city;

    private Market $market;

    private Merchant $merchant;

    private Store $store;

    private Category $category;

    private Brand $brand;

    private Product $product;

    private ProductVariant $variant;

    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Geography & District
        $this->governorate = Governorate::create([
            'name_ar' => 'القاهرة',
            'name_en' => 'Cairo',
            'code' => 'CAI',
        ]);

        $this->city = City::create([
            'governorate_id' => $this->governorate->id,
            'name_ar' => 'وسط البلد (العتبة)',
            'name_en' => 'Downtown (Attaba)',
        ]);

        $this->market = Market::create([
            'public_id' => (string) Str::ulid(),
            'city_id' => $this->city->id,
            'name_ar' => 'شارع عبد العزيز',
            'name_en' => 'Abdel Aziz Street',
            'slug' => 'abdel-aziz-street',
            'description_ar' => 'المركز التجاري الأكبر في مصر لتجارة الأجهزة الكهربائية والإلكترونيات.',
            'description_en' => 'Egypt\'s premier specialized district for electronics and home appliances.',
            'status' => 'active',
            'opening_hours_note' => '10:00 AM – 11:30 PM',
        ]);

        // 2. Merchant & Store
        $this->merchant = Merchant::create([
            'public_id' => (string) Str::ulid(),
            'display_name' => 'Safari Electronics Corp',
            'legal_name' => 'Safari Electronics LLC',
            'business_type' => BusinessType::Retail,
            'verification_status' => VerificationStatus::Approved,
            'status' => MerchantStatus::Active,
        ]);

        $this->store = Store::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $this->merchant->id,
            'market_id' => $this->market->id,
            'governorate_id' => $this->governorate->id,
            'city_id' => $this->city->id,
            'district' => 'Abdel Aziz St',
            'name_ar' => 'محل سفاري للإلكترونيات',
            'name_en' => 'Safari Tech Store',
            'slug' => 'safari-tech-store',
            'description' => 'أفضل عروض الهواتف والشاشات في شارع عبد العزيز.',
            'contact_phone' => '+201000000010',
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
            'visibility' => StoreVisibility::Public,
        ]);

        // 3. Category, Brand, Product & Listing
        $this->category = Category::create([
            'name_ar' => 'موبايلات وتابلت',
            'name_en' => 'Mobiles & Tablets',
            'slug' => 'mobiles-tablets',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->brand = Brand::create([
            'name' => 'Samsung',
            'slug' => 'samsung',
        ]);

        $this->product = Product::create([
            'public_id' => (string) Str::ulid(),
            'brand_id' => $this->brand->id,
            'primary_category_id' => $this->category->id,
            'name_ar' => 'سامسونج جالاكسي S25 ألترا',
            'name_en' => 'Samsung Galaxy S25 Ultra',
            'model' => 'SM-S938B',
            'catalog_status' => 'active',
        ]);

        $this->variant = ProductVariant::create([
            'public_id' => (string) Str::ulid(),
            'product_id' => $this->product->id,
            'canonical_sku' => 'SAM-S25U-256-BLK',
            'color_name_ar' => 'أسود فانتوم',
            'color_name_en' => 'Phantom Black',
            'color_hex' => '#111111',
            'status' => 'active',
        ]);

        $this->listing = Listing::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $this->merchant->id,
            'store_id' => $this->store->id,
            'product_variant_id' => $this->variant->id,
            'seller_sku' => 'SAF-S25U-01',
            'price' => 48500.00,
            'currency' => 'EGP',
            'condition' => 'new',
            'status' => ListingStatus::Active,
            'visibility' => 'public',
            'stock_quantity' => 10,
        ]);
    }

    public function test_default_shopping_mode_is_general(): void
    {
        $response = $this->get('/store');

        $response->assertStatus(200);
        $response->assertSee('Commercial Districts');
        $response->assertSee('Shop by Store');
        $response->assertSee('All Departments');
        $this->assertEquals(ShoppingModeService::MODE_GENERAL, session(ShoppingModeService::SESSION_MODE, ShoppingModeService::MODE_GENERAL));
    }

    public function test_shopping_mode_switcher_endpoint_switches_to_district_mode(): void
    {
        $response = $this->post('/shopping-mode/switch', [
            'mode' => 'district',
            'district' => $this->market->slug,
        ]);

        $response->assertRedirect('/districts/'.$this->market->slug);
        $this->assertEquals(ShoppingModeService::MODE_DISTRICT, session(ShoppingModeService::SESSION_MODE));
        $this->assertEquals($this->market->slug, session(ShoppingModeService::SESSION_DISTRICT_SLUG));
    }

    public function test_shopping_mode_switcher_endpoint_switches_to_shop_mode(): void
    {
        $response = $this->post('/shopping-mode/switch', [
            'mode' => 'shop',
            'shop' => $this->store->slug,
        ]);

        $response->assertRedirect('/shops/'.$this->store->slug);
        $this->assertEquals(ShoppingModeService::MODE_SHOP, session(ShoppingModeService::SESSION_MODE));
        $this->assertEquals($this->store->slug, session(ShoppingModeService::SESSION_SHOP_SLUG));
    }

    public function test_shopping_mode_switcher_json_response(): void
    {
        $response = $this->postJson('/shopping-mode/switch', [
            'mode' => 'general',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'mode' => 'general',
        ]);
        $this->assertEquals(ShoppingModeService::MODE_GENERAL, session(ShoppingModeService::SESSION_MODE));
    }

    public function test_district_discovery_index_renders_districts_in_english_and_arabic(): void
    {
        // English
        $responseEn = $this->get('/districts');
        $responseEn->assertStatus(200);
        $responseEn->assertSee('Commercial Districts');
        $responseEn->assertSee('Abdel Aziz Street');
        $responseEn->assertSee('1 store');

        // Arabic
        $responseAr = $this->get('/ar/districts');
        $responseAr->assertStatus(200);
        $responseAr->assertSee('الأسواق والشوارع التجارية');
        $responseAr->assertSee('شارع عبد العزيز');
        $responseAr->assertSee('متجر');

        // Backward compatibility route /markets
        $responseMarket = $this->get('/markets');
        $responseMarket->assertStatus(200);
        $responseMarket->assertSee('Abdel Aziz Street');
    }

    public function test_district_discovery_derives_district_from_delivery_location(): void
    {
        $this->withSession([
            'delivery_location' => [
                'governorate_id' => $this->governorate->id,
                'city_id' => $this->city->id,
                'label_en' => 'Downtown (Attaba), Cairo',
                'label_ar' => 'وسط البلد (العتبة)، القاهرة',
            ],
        ]);

        $response = $this->get('/districts');
        $response->assertStatus(200);
        $response->assertSee('Nearest to your delivery address');
        $response->assertSee('Abdel Aziz Street');
    }

    public function test_district_storefront_hub_renders_district_products_and_stores(): void
    {
        $response = $this->get('/districts/'.$this->market->slug);

        $response->assertStatus(200);
        $response->assertSee('Abdel Aziz Street');
        $response->assertSee('District Products &amp; Deals', false);
        $response->assertSee('Verified Shops on Street');
        $response->assertSee('Samsung Galaxy S25 Ultra');
        $response->assertSee('Safari Tech Store');
        $response->assertSee('48,500.00');
        $response->assertSee('Add to Cart');

        // Backward compatibility route /markets/{slug}
        $responseMarket = $this->get('/markets/'.$this->market->slug);
        $responseMarket->assertStatus(200);
        $responseMarket->assertSee('Samsung Galaxy S25 Ultra');
    }

    public function test_district_product_filtering_stays_scoped_to_district(): void
    {
        // Second market with a different store and listing
        $market2 = Market::create([
            'public_id' => (string) Str::ulid(),
            'city_id' => $this->city->id,
            'name_ar' => 'سوق العبور',
            'name_en' => 'El Obour Market',
            'slug' => 'el-obour-market',
            'status' => 'active',
        ]);

        $store2 = Store::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $this->merchant->id,
            'market_id' => $market2->id,
            'governorate_id' => $this->governorate->id,
            'city_id' => $this->city->id,
            'name_ar' => 'محل فاكهة العبور',
            'name_en' => 'Obour Fruits Shop',
            'slug' => 'obour-fruits-shop',
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
            'visibility' => StoreVisibility::Public,
        ]);

        $product2 = Product::create([
            'public_id' => (string) Str::ulid(),
            'brand_id' => $this->brand->id,
            'primary_category_id' => $this->category->id,
            'name_ar' => 'صندوق مانجو عويس فاخر',
            'name_en' => 'Premium Mango Box',
            'catalog_status' => 'active',
        ]);

        $variant2 = ProductVariant::create([
            'public_id' => (string) Str::ulid(),
            'product_id' => $product2->id,
            'canonical_sku' => 'MAN-BOX-01',
            'status' => 'active',
        ]);

        Listing::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $this->merchant->id,
            'store_id' => $store2->id,
            'product_variant_id' => $variant2->id,
            'seller_sku' => 'OBR-MAN-01',
            'price' => 350.00,
            'currency' => 'EGP',
            'condition' => 'new',
            'status' => ListingStatus::Active,
            'visibility' => 'public',
            'stock_quantity' => 20,
        ]);

        // Browsing Abdel Aziz Street must NOT display products from El Obour Market
        $response = $this->get('/districts/'.$this->market->slug);
        $response->assertStatus(200);
        $response->assertSee('Samsung Galaxy S25 Ultra');
        $response->assertDontSee('Premium Mango Box');
    }

    public function test_shop_directory_index_renders_and_filters(): void
    {
        $response = $this->get('/shops');

        $response->assertStatus(200);
        $response->assertSee('Shop Directory &amp; Verified Storefronts', false);
        $response->assertSee('Safari Tech Store');
        $response->assertSee('Abdel Aziz Street');

        // Backward compatibility route /stores
        $responseStores = $this->get('/stores');
        $responseStores->assertStatus(200);
        $responseStores->assertSee('Safari Tech Store');
    }

    public function test_shop_storefront_renders_isolated_merchant_inventory(): void
    {
        $response = $this->get('/shops/'.$this->store->slug);

        $response->assertStatus(200);
        $response->assertSee('Safari Tech Store');
        $response->assertSee('Abdel Aziz Street');
        $response->assertSee('Samsung Galaxy S25 Ultra');
        $response->assertSee('48,500.00');
        $response->assertDontSee('WhatsApp');

        // Backward compatibility route /stores/{slug}
        $responseStoresSlug = $this->get('/stores/'.$this->store->slug);
        $responseStoresSlug->assertStatus(200);
        $responseStoresSlug->assertSee('Safari Tech Store');
    }

    public function test_product_detail_page_adapts_to_district_and_store_context(): void
    {
        // With district parameter
        $responseDistrict = $this->get('/products/'.$this->product->public_id.'?district='.$this->market->slug);
        $responseDistrict->assertStatus(200);
        $responseDistrict->assertSee('District offers in: Abdel Aziz Street');

        // With store parameter
        $responseStore = $this->get('/products/'.$this->product->public_id.'?store='.$this->store->slug);
        $responseStore->assertStatus(200);
        $responseStore->assertSee('Offer from store: Safari Tech Store');
    }

    public function test_shopping_mode_reset_endpoint(): void
    {
        $this->withSession([
            ShoppingModeService::SESSION_MODE => ShoppingModeService::MODE_DISTRICT,
            ShoppingModeService::SESSION_DISTRICT_SLUG => $this->market->slug,
        ]);

        $response = $this->get('/shopping-mode/reset');
        $response->assertRedirect(route('store.index'));
        $this->assertEquals(ShoppingModeService::MODE_GENERAL, session(ShoppingModeService::SESSION_MODE));
        $this->assertNull(session(ShoppingModeService::SESSION_DISTRICT_SLUG));
    }

    public function test_homepage_in_general_mode_shows_listings_across_all_districts(): void
    {
        $secondMarket = Market::create([
            'public_id' => (string) Str::ulid(),
            'city_id' => $this->city->id,
            'name_ar' => 'مول البستان',
            'name_en' => 'Al-Bustan Mall',
            'slug' => 'el-bustan-mall',
            'status' => 'active',
        ]);

        $secondStore = Store::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $this->merchant->id,
            'market_id' => $secondMarket->id,
            'governorate_id' => $this->governorate->id,
            'city_id' => $this->city->id,
            'name_ar' => 'متجر البستان',
            'name_en' => 'Bustan Tech Store',
            'slug' => 'bustan-tech-store',
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
            'visibility' => StoreVisibility::Public,
        ]);

        $gamingCategory = Category::create([
            'public_id' => (string) Str::ulid(),
            'slug' => 'gaming-consoles',
            'name_ar' => 'أجهزة ألعاب',
            'name_en' => 'Gaming Consoles',
            'is_active' => true,
        ]);

        $gamingProduct = Product::create([
            'public_id' => (string) Str::ulid(),
            'brand_id' => $this->brand->id,
            'primary_category_id' => $gamingCategory->id,
            'name_ar' => 'بلايستيشن 5 سليم',
            'name_en' => 'PlayStation 5 Slim Console',
            'catalog_status' => 'active',
        ]);

        $gamingVariant = ProductVariant::create([
            'public_id' => (string) Str::ulid(),
            'product_id' => $gamingProduct->id,
            'canonical_sku' => 'PS5-SLIM-01',
            'status' => 'active',
        ]);

        Listing::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $this->merchant->id,
            'store_id' => $secondStore->id,
            'product_variant_id' => $gamingVariant->id,
            'seller_sku' => 'BST-PS5-01',
            'price' => 28500.00,
            'currency' => 'EGP',
            'condition' => 'new',
            'status' => ListingStatus::Active,
            'visibility' => 'public',
            'stock_quantity' => 5,
        ]);

        // General mode homepage must include listings from all active markets, not just the first pilot market
        $generalResponse = $this->get('/');
        $generalResponse->assertStatus(200);
        $generalResponse->assertSee('PlayStation 5 Slim Console');

        // Explicit district mode must scope homepage listings to the selected district
        $districtResponse = $this->get('/?mode=district&district='.$this->market->slug);
        $districtResponse->assertStatus(200);
        $districtResponse->assertDontSee('PlayStation 5 Slim Console');
    }
}
