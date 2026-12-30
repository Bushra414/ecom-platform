<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Catalog\Actions\DetectBrandFromTitle;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Market;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ArchitectureOptimizationTest extends TestCase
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

    public function test_order_status_enum_cast_labels_and_suborder_recalculation(): void
    {
        $customer = User::factory()->create();
        $owner = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($owner, new CreateMerchantData(
            displayName: 'Enum Test Shop',
            businessType: BusinessType::Retail,
        ));
        $market = Market::firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'متجر اختبار',
            nameEn: 'Enum Store',
        ));

        $order = Order::create([
            'customer_id' => $customer->id,
            'payment_method' => 'cash_on_delivery',
            'subtotal' => 100,
            'shipping_fee' => 0,
            'total_amount' => 100,
        ]);

        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame('Pending Confirmation', $order->statusLabel());
        $this->assertSame('بانتظار التأكيد', $order->status->label('ar'));

        $suborder = Suborder::create([
            'order_id' => $order->id,
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'status' => 'delivered',
            'subtotal' => 100,
            'shipping_fee' => 0,
            'total_amount' => 100,
        ]);

        $order->recalculateStatusFromSuborders();
        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);

        $suborder->update(['status' => 'out_for_delivery']);
        $order->recalculateStatusFromSuborders();
        $this->assertSame(OrderStatus::OutForDelivery, $order->fresh()->status);
    }

    public function test_detect_brand_from_title_matches_aliases_and_creates_custom_brands(): void
    {
        $detector = app(DetectBrandFromTitle::class);
        $apple = Brand::where('slug', 'apple')->first();

        if ($apple !== null) {
            $this->assertSame($apple->id, $detector->execute('آيفون 16 برو ماكس'));
            $this->assertSame($apple->id, $detector->execute('Apple iPhone 15'));
        }

        $createdId = $detector->resolveOrCreate(null, 'CustomEgyptianBrand');
        $this->assertNotNull($createdId);
        $this->assertSame($createdId, $detector->resolveOrCreate(null, 'customegyptianbrand'));
    }

    public function test_api_cart_enforces_color_selection_and_resolves_color_variant_listing(): void
    {
        $owner = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($owner, new CreateMerchantData(
            displayName: 'Color Shop',
            businessType: BusinessType::Retail,
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $market = Market::firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'متجر ألوان',
            nameEn: 'Color Store',
        ));
        $store->update([
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);

        $category = Category::where('is_assignable', true)->firstOrFail();
        $product = Product::create([
            'primary_category_id' => $category->id,
            'name_ar' => 'سماعة ألوان',
            'name_en' => 'Multi Color Headset',
            'catalog_status' => CatalogStatus::Active,
        ]);

        $blackVariant = ProductVariant::create([
            'product_id' => $product->id,
            'color_name_en' => 'Black',
            'color_hex' => '#000000',
            'option_signature' => 'black-000000',
            'status' => 'active',
        ]);
        $blueVariant = ProductVariant::create([
            'product_id' => $product->id,
            'color_name_en' => 'Blue',
            'color_hex' => '#0000FF',
            'option_signature' => 'blue-0000ff',
            'status' => 'active',
        ]);

        $blackListing = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $blackVariant->id,
            'price' => 500,
            'stock_quantity' => 5,
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
        ]);
        $blueListing = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $blueVariant->id,
            'price' => 550,
            'stock_quantity' => 5,
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
        ]);

        $customer = User::factory()->create();
        $customer->assignRole('customer');
        Sanctum::actingAs($customer);

        // Missing color selection must return 422
        $this->postJson(route('api.v1.customer.cart.items.store'), [
            'listing_id' => $blackListing->public_id,
            'quantity' => 1,
        ])->assertStatus(422);

        // Passing blue color hex alongside black listing resolves to blue listing automatically
        $res = $this->postJson(route('api.v1.customer.cart.items.store'), [
            'listing_id' => $blackListing->public_id,
            'quantity' => 1,
            'selected_color' => ['name' => 'Blue', 'hex' => '#0000FF'],
        ])->assertCreated();

        $res->assertJsonPath('data.stores.0.items.0.listing_id', $blueListing->public_id);
        $res->assertJsonPath('data.subtotal', 550);
    }

    public function test_mobile_home_feed_caches_and_invalidates_on_category_change(): void
    {
        Cache::flush();

        $this->getJson(route('api.v1.home'))->assertOk();
        $this->assertTrue(Cache::has('mobile_home_feed'));

        Category::create([
            'slug' => 'temp-cache-invalidate-cat',
            'name_ar' => 'تصنيف مؤقت',
            'name_en' => 'Temp Category',
            'is_active' => true,
        ]);

        $this->assertFalse(Cache::has('mobile_home_feed'));
    }

    public function test_catalog_endpoints_cache_plain_arrays_with_database_cache_driver(): void
    {
        config(['cache.default' => 'database']);
        Cache::clear();

        $this->getJson('/api/v1/categories?tree=1')->assertOk();
        $this->getJson('/api/v1/categories?tree=1')->assertOk();

        $this->getJson(route('api.v1.home'))->assertOk();
        $this->getJson(route('api.v1.home'))->assertOk();
    }
}
