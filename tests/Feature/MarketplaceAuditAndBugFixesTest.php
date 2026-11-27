<?php

namespace Tests\Feature;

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
use App\Modules\Orders\Enums\PaymentMethod;
use App\Modules\Orders\Models\CustomerAddress;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\CartService;
use App\Modules\Orders\Services\CheckoutService;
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

class MarketplaceAuditAndBugFixesTest extends TestCase
{
    use RefreshDatabase;

    private User $merchantUser;

    private Store $mobileStore;

    private Store $gamingStore;

    private Category $smartphonesCat;

    private Category $gamingCat;

    private Product $ps5Product;

    private ProductVariant $ps5Variant;

    private Product $phoneProduct;

    private ProductVariant $phoneVariant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            GeographyAndMarketSeeder::class,
            CategoryAndBrandSeeder::class,
            StoreTypeAndCategoryAttributeSeeder::class,
        ]);

        $this->smartphonesCat = Category::where('slug', 'smartphones')->first();
        $this->gamingCat = Category::where('slug', 'gaming-consoles')->first();
        $mobilesStoreType = StoreType::where('slug', 'mobiles-computers')->first();
        $gamingStoreType = StoreType::where('slug', 'gaming-store')->first();

        $this->merchantUser = User::factory()->create(['name' => 'Merchant Tarek']);
        $this->merchantUser->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($this->merchantUser, new CreateMerchantData(
            displayName: 'Tech Hub',
            legalName: 'Tech Hub LLC',
            businessType: BusinessType::Retail
        ));
        $merchant->verification_status = VerificationStatus::Approved;
        $merchant->save();

        $market = Market::first();

        $this->mobileStore = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'store_type_id' => $mobilesStoreType->id,
            'public_id' => (string) Str::ulid(),
            'slug' => 'tech-hub-store',
            'name_ar' => 'تك هب',
            'name_en' => 'Tech Hub',
            'verification_status' => StoreVerificationStatus::Verified,
            'is_active' => true,
        ]);

        $this->gamingStore = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'store_type_id' => $gamingStoreType->id,
            'public_id' => (string) Str::ulid(),
            'slug' => 'gamers-store',
            'name_ar' => 'متجر الألعاب',
            'name_en' => 'Gamers Store',
            'verification_status' => StoreVerificationStatus::Verified,
            'is_active' => true,
        ]);

        $brand = Brand::first();

        // Create PS5 Gaming product
        $this->ps5Product = Product::create([
            'public_id' => (string) Str::ulid(),
            'brand_id' => $brand->id,
            'primary_category_id' => $this->gamingCat->id,
            'name_ar' => 'سوني بلايستيشن 5 سليم',
            'name_en' => 'Sony PlayStation 5 Slim',
            'model' => 'CFI-2000',
            'catalog_status' => CatalogStatus::Active,
        ]);
        $this->ps5Variant = ProductVariant::create([
            'public_id' => (string) Str::ulid(),
            'product_id' => $this->ps5Product->id,
            'gtin' => '6220000000001',
            'canonical_sku' => 'SNY-PS5-SLIM',
            'color_name_ar' => 'أبيض',
            'color_name_en' => 'White',
            'color_hex' => '#FFFFFF',
        ]);

        // Create Smartphone product
        $this->phoneProduct = Product::create([
            'public_id' => (string) Str::ulid(),
            'brand_id' => $brand->id,
            'primary_category_id' => $this->smartphonesCat->id,
            'name_ar' => 'سامسونج جالاكسي إس 24',
            'name_en' => 'Samsung Galaxy S24',
            'model' => 'SM-S921B',
            'catalog_status' => CatalogStatus::Active,
            'colors' => [
                ['name' => 'Titanium Gray', 'hex' => '#707070'],
                ['name' => 'Onyx Black', 'hex' => '#1A1A1A'],
            ],
        ]);
        $this->phoneVariant = ProductVariant::create([
            'public_id' => (string) Str::ulid(),
            'product_id' => $this->phoneProduct->id,
            'gtin' => '6220000000002',
            'canonical_sku' => 'SAM-S24-BLK',
            'color_name_ar' => 'أسود',
            'color_name_en' => 'Onyx Black',
            'color_hex' => '#1A1A1A',
        ]);
    }

    public function test_mobile_store_cannot_claim_gaming_product(): void
    {
        // Select mobile store as active store
        $response = $this->actingAs($this->merchantUser)
            ->withSession(['active_store_id' => $this->mobileStore->id])
            ->postJson('/merchant/products/claim', [
                'product_variant_id' => $this->ps5Variant->id,
                'price' => 30000,
                'stock_quantity' => 5,
            ]);

        $response->assertStatus(422);
        $response->assertJsonFragment(['success' => false]);
    }

    public function test_gaming_store_can_claim_gaming_product(): void
    {
        $response = $this->actingAs($this->merchantUser)
            ->withSession(['active_store_id' => $this->gamingStore->id])
            ->postJson('/merchant/products/claim', [
                'product_variant_id' => $this->ps5Variant->id,
                'price' => 30000,
                'stock_quantity' => 5,
            ]);

        $response->assertStatus(200);
        $response->assertJsonFragment(['success' => true]);
    }

    public function test_mobile_store_cannot_create_product_in_gaming_category(): void
    {
        $response = $this->actingAs($this->merchantUser)
            ->withSession(['active_store_id' => $this->mobileStore->id])
            ->post('/merchant/products/create', [
                'name_ar' => 'ذراع بلايستيشن جديدة',
                'primary_category_id' => $this->gamingCat->id,
                'price' => 3500,
                'stock_quantity' => 10,
                'condition' => 'new',
            ]);

        $response->assertSessionHasErrors(['primary_category_id']);
    }

    public function test_catalog_search_filters_out_ineligible_store_type_products(): void
    {
        // Search for PS5 while mobile store is active
        $response = $this->actingAs($this->merchantUser)
            ->withSession(['active_store_id' => $this->mobileStore->id])
            ->getJson('/merchant/products/catalog-search?q=PlayStation');
        $response->assertStatus(200);

        // Should return 0 products because PS5 is gaming and active store is mobile
        $products = $response->json('products');
        $this->assertEmpty($products);

        // Search for Samsung Galaxy
        $responsePhone = $this->actingAs($this->merchantUser)
            ->withSession(['active_store_id' => $this->mobileStore->id])
            ->getJson('/merchant/products/catalog-search?q=Galaxy');
        $responsePhone->assertStatus(200);
        $this->assertNotEmpty($responsePhone->json('products'));
    }

    public function test_role_aware_account_navigation_for_customer_and_merchant(): void
    {
        // 1. Customer
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $this->assertEquals('customer.dashboard', $customer->getDashboardRouteName());
        $this->assertEquals('customer.orders.index', $customer->getOrdersRouteName());

        $resCustomer = $this->actingAs($customer)->get('/');
        $resCustomer->assertStatus(200);
        $resCustomer->assertSee(route('customer.dashboard'));

        // 2. Merchant
        $this->assertEquals('merchant.dashboard', $this->merchantUser->getDashboardRouteName());
        $this->assertEquals('merchant.orders.index', $this->merchantUser->getOrdersRouteName());

        $resMerchant = $this->actingAs($this->merchantUser)->get('/');
        $resMerchant->assertStatus(200);
        $resMerchant->assertSee(route('merchant.dashboard'));
        $resMerchant->assertDontSee(route('customer.dashboard'));

        // 3. Unified /dashboard route redirect
        $resDash = $this->actingAs($this->merchantUser)->get('/dashboard');
        $resDash->assertRedirect(route('merchant.dashboard'));
    }

    public function test_secondary_navbar_does_not_contain_overlapping_district_pill(): void
    {
        $market = Market::first();
        $response = $this->withSession(['shopping_mode' => 'district', 'district_id' => $market->id])
            ->get('/districts');

        $response->assertStatus(200);
        // The redundant indicator "District: ... Exit" in the secondary strip is removed
        $response->assertDontSee('bg-amber-500/15');
        $response->assertDontSee('📍 District:');
        $response->assertDontSee('📍 المنطقة:');
    }

    public function test_product_detail_page_localization_and_selectable_colors(): void
    {
        // Create an active listing for the phone
        $listing = Listing::create([
            'public_id' => (string) Str::ulid(),
            'store_id' => $this->mobileStore->id,
            'merchant_id' => $this->mobileStore->merchant_id,
            'product_variant_id' => $this->phoneVariant->id,
            'seller_sku' => 'SKU-S24',
            'price' => 35000,
            'currency' => 'EGP',
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
            'stock_quantity' => 15,
        ]);

        // English PDP
        $resEn = $this->get('/products/'.$this->phoneProduct->public_id);
        $resEn->assertStatus(200);
        $resEn->assertSee('Samsung Galaxy S24');
        $resEn->assertSee('Titanium Gray');
        $resEn->assertSee('Onyx Black');
        $resEn->assertSee('data-color-btn', false);
        $resEn->assertSee('Technical Specifications & Details');
        $resEn->assertSee('Similar Products & Alternatives');
        $resEn->assertSee('Compatible Accessories & Add-ons');

        // Arabic PDP
        $resAr = $this->get('/ar/products/'.$this->phoneProduct->public_id);
        $resAr->assertStatus(200);
        $resAr->assertSee('سامسونج جالاكسي إس 24');
        $resAr->assertSee('المواصفات الفنية والخصائص');
        $resAr->assertSee('منتجات مشابهة وبدائل مقترحة');
        $resAr->assertSee('إكسسوارات ومستلزمات متوافقة');
    }

    public function test_selected_color_persists_in_cart_and_order(): void
    {
        $listing = Listing::create([
            'public_id' => (string) Str::ulid(),
            'store_id' => $this->mobileStore->id,
            'merchant_id' => $this->mobileStore->merchant_id,
            'product_variant_id' => $this->phoneVariant->id,
            'seller_sku' => 'SKU-S24-COLOR',
            'price' => 35000,
            'currency' => 'EGP',
            'condition' => ProductCondition::New,
            'status' => ListingStatus::Active,
            'stock_quantity' => 15,
        ]);

        $customer = User::factory()->create();
        $customer->assignRole('customer');

        // 1. Add to cart with selected color
        $cartService = app(CartService::class);
        $cart = $cartService->resolveCart($customer);

        $selectedColor = [
            'name' => 'Titanium Gray',
            'hex' => '#707070',
        ];

        $cartItem = $cartService->addItem($cart, $listing, 1, $selectedColor);
        $this->assertNotNull($cartItem);
        $this->assertEquals($selectedColor, $cartItem->selected_color);

        // 2. Add second item with DIFFERENT color -> separate cart item
        $selectedColor2 = [
            'name' => 'Onyx Black',
            'hex' => '#1A1A1A',
        ];
        $cartItem2 = $cartService->addItem($cart, $listing, 1, $selectedColor2);
        $this->assertNotEquals($cartItem->id, $cartItem2->id);
        $this->assertEquals($selectedColor2, $cartItem2->selected_color);

        // Verify Cart summary contains selected_color
        $summary = $cartService->summarize($cart);
        $firstItemSummary = $summary['stores'][0]['items'][0];
        $this->assertArrayHasKey('selected_color', $firstItemSummary);
        $this->assertEquals($selectedColor, $firstItemSummary['selected_color']);

        // 3. Checkout creates order with selected_color on OrderItem
        $address = CustomerAddress::create([
            'user_id' => $customer->id,
            'title' => 'Home',
            'recipient_name' => 'Ahmed Customer',
            'phone' => '+201012345678',
            'street_address' => '10 Tahrir St',
            'governorate_id' => Market::first()?->governorate_id,
            'city_id' => Market::first()?->city_id,
        ]);

        $checkoutService = app(CheckoutService::class);

        $order = $checkoutService->placeOrder(
            customer: $customer,
            cart: $cart,
            address: $address,
            storeFulfillments: [],
            paymentMethod: PaymentMethod::CashOnDelivery,
            ipAddress: '127.0.0.1'
        );

        $this->assertInstanceOf(Order::class, $order);
        $orderItems = $order->items;
        $this->assertCount(2, $orderItems);
        $colorsInOrder = $orderItems->pluck('selected_color')->all();
        $this->assertContains($selectedColor, $colorsInOrder);
        $this->assertContains($selectedColor2, $colorsInOrder);
    }
}
