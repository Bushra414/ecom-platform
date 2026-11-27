<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Catalog\Actions\ProposeProduct;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Listings\Actions\CreateListing;
use App\Modules\Listings\Data\CreateListingData;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\MerchantStatus;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\CustomerOrderActionService;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\City;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreType;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ColorInventoryTest extends TestCase
{
    use RefreshDatabase;

    private User $merchantUser;

    private Merchant $merchant;

    private Store $store;

    private Category $category;

    private Brand $brand;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            GeographyAndMarketSeeder::class,
            CategoryAndBrandSeeder::class,
            StoreTypeAndCategoryAttributeSeeder::class,
        ]);

        $gov = Governorate::firstOrCreate(['code' => 'CAI'], ['name_ar' => 'القاهرة', 'name_en' => 'Cairo']);
        $city = City::firstOrCreate(['governorate_id' => $gov->id, 'name_en' => 'Downtown'], ['name_ar' => 'وسط البلد']);

        $storeType = StoreType::firstOrCreate(
            ['slug' => 'test-mobiles'],
            ['public_id' => (string) Str::ulid(), 'name_ar' => 'موبايلات', 'name_en' => 'Mobiles', 'is_active' => true]
        );

        $this->category = Category::firstOrCreate(
            ['slug' => 'test-smartphones'],
            ['name_ar' => 'هواتف ذكية', 'name_en' => 'Smartphones', 'is_active' => true]
        );
        $storeType->categories()->syncWithoutDetaching([$this->category->id]);

        $this->brand = Brand::firstOrCreate(['slug' => 'test-brand'], ['name' => 'TestBrand']);

        $this->merchantUser = User::factory()->create(['status' => 'active', 'locale' => 'en']);
        $this->merchantUser->assignRole('merchant');

        $this->merchant = Merchant::create([
            'public_id' => (string) Str::ulid(),
            'legal_name' => 'Color Test Merchant LLC',
            'display_name' => 'Color Test Store',
            'business_type' => BusinessType::Retail,
            'verification_status' => VerificationStatus::Approved,
            'status' => MerchantStatus::Active,
        ]);

        DB::table('merchant_members')->insert([
            'merchant_id' => $this->merchant->id,
            'user_id' => $this->merchantUser->id,
            'role' => 'owner',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $market = Market::first();

        $this->store = Store::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $this->merchant->id,
            'market_id' => $market?->id,
            'store_type_id' => $storeType->id,
            'governorate_id' => $gov->id,
            'city_id' => $city->id,
            'name_ar' => 'متجر الألوان التجريبي',
            'name_en' => 'Color Test Branch',
            'slug' => 'color-test-branch-'.Str::random(6),
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
            'visibility' => StoreVisibility::Public,
        ]);
    }

    public function test_merchant_can_create_product_with_multiple_color_stocks(): void
    {
        $colors = [
            ['name' => 'Black', 'hex' => '#000000', 'stock' => 15],
            ['name' => 'White', 'hex' => '#FFFFFF', 'stock' => 8],
            ['name' => 'Blue', 'hex' => '#0000FF', 'stock' => 12],
            ['name' => 'Green', 'hex' => '#008000', 'stock' => 0],
        ];

        $response = $this->actingAs($this->merchantUser)
            ->withSession(['active_store_id' => $this->store->id])
            ->post(route('merchant.products.store_new'), [
                'name_ar' => 'هاتف تجريبي للألوان',
                'name_en' => 'Color Test Phone',
                'primary_category_id' => $this->category->id,
                'brand_id' => $this->brand->id,
                'price' => 10000.00,
                'condition' => 'new',
                'colors' => json_encode($colors),
            ]);

        $response->assertRedirect();

        $product = Product::where('name_en', 'Color Test Phone')->first();
        $this->assertNotNull($product);
        $this->assertEquals('normalized', $product->color_variant_state);

        // 4 ProductVariants must have been created
        $variants = $product->variants;
        $this->assertCount(4, $variants);

        // Each variant must have its own listing in this store with matching stock
        $listings = Listing::where('store_id', $this->store->id)
            ->whereIn('product_variant_id', $variants->pluck('id'))
            ->get();
        $this->assertCount(4, $listings);

        $blackVariant = $variants->firstWhere('color_hex', '#000000');
        $this->assertNotNull($blackVariant);
        $blackListing = $listings->firstWhere('product_variant_id', $blackVariant->id);
        $this->assertEquals(15, $blackListing->stock_quantity);

        $greenVariant = $variants->firstWhere('color_hex', '#008000');
        $this->assertNotNull($greenVariant);
        $greenListing = $listings->firstWhere('product_variant_id', $greenVariant->id);
        $this->assertEquals(0, $greenListing->stock_quantity);

        // Total stock across all color listings equals 35
        $this->assertEquals(35, $listings->sum('stock_quantity'));
    }

    public function test_merchant_can_update_individual_color_stock(): void
    {
        $colors = [
            ['name' => 'Black', 'hex' => '#000000', 'stock' => 10],
            ['name' => 'White', 'hex' => '#FFFFFF', 'stock' => 5],
        ];

        $proposeAction = app(ProposeProduct::class);
        $product = $proposeAction->execute($this->merchant, $this->merchantUser, [
            'primary_category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'name_ar' => 'تعديل مخزون الألوان',
            'name_en' => 'Edit Color Stock Phone',
            'colors' => $colors,
        ]);

        $createListingAction = app(CreateListing::class);
        $listing = $createListingAction->execute($this->store, $this->merchantUser, new CreateListingData(
            productVariantId: $product->variants->first()->id,
            price: 5000.00,
            colorStocks: [
                ['variant_id' => $product->variants[0]->id, 'stock' => 10],
                ['variant_id' => $product->variants[1]->id, 'stock' => 5],
            ],
        ));

        // Update Black to 20, White to 0
        $updatedColors = [
            ['name' => 'Black', 'hex' => '#000000', 'stock' => 20],
            ['name' => 'White', 'hex' => '#FFFFFF', 'stock' => 0],
        ];

        $response = $this->actingAs($this->merchantUser)
            ->withSession(['active_store_id' => $this->store->id])
            ->put(route('merchant.products.update', $listing), [
                'store_id' => $this->store->id,
                'name_ar' => 'تعديل مخزون الألوان',
                'name_en' => 'Edit Color Stock Phone',
                'price' => 5000.00,
                'condition' => 'new',
                'colors' => json_encode($updatedColors),
            ]);

        $response->assertRedirect();

        $blackListing = Listing::where('store_id', $this->store->id)
            ->where('product_variant_id', $product->variants[0]->id)
            ->first();
        $this->assertEquals(20, $blackListing->stock_quantity);

        $whiteListing = Listing::where('store_id', $this->store->id)
            ->where('product_variant_id', $product->variants[1]->id)
            ->first();
        $this->assertEquals(0, $whiteListing->stock_quantity);
    }

    public function test_customer_cannot_add_out_of_stock_color_to_cart(): void
    {
        $colors = [
            ['name' => 'InStockColor', 'hex' => '#111111', 'stock' => 10],
            ['name' => 'OutOfStockColor', 'hex' => '#999999', 'stock' => 0],
        ];

        $proposeAction = app(ProposeProduct::class);
        $product = $proposeAction->execute($this->merchant, $this->merchantUser, [
            'primary_category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'name_ar' => 'منتج نافذ تجريبي',
            'name_en' => 'OOS Color Test Phone',
            'colors' => $colors,
        ]);
        $product->update(['catalog_status' => CatalogStatus::Active]);

        $createListingAction = app(CreateListing::class);
        $createListingAction->execute($this->store, $this->merchantUser, new CreateListingData(
            productVariantId: $product->variants->first()->id,
            price: 2000.00,
            colorStocks: [
                ['variant_id' => $product->variants[0]->id, 'stock' => 10],
                ['variant_id' => $product->variants[1]->id, 'stock' => 0],
            ],
        ));

        $oosListing = Listing::where('store_id', $this->store->id)
            ->where('product_variant_id', $product->variants[1]->id)
            ->first();

        // Customer attempts to add the OOS color to cart
        $response = $this->postJson(route('cart.items.store'), [
            'listing_id' => $oosListing->public_id,
            'selected_color' => ['name' => 'OutOfStockColor', 'hex' => '#999999'],
            'quantity' => 1,
        ]);

        $response->assertStatus(422);
    }

    public function test_customer_can_add_in_stock_color_to_cart(): void
    {
        $colors = [
            ['name' => 'AvailableColor', 'hex' => '#333333', 'stock' => 12],
        ];

        $proposeAction = app(ProposeProduct::class);
        $product = $proposeAction->execute($this->merchant, $this->merchantUser, [
            'primary_category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'name_ar' => 'منتج متوفر',
            'name_en' => 'Available Color Phone',
            'colors' => $colors,
        ]);
        $product->update(['catalog_status' => CatalogStatus::Active]);

        $createListingAction = app(CreateListing::class);
        $createListingAction->execute($this->store, $this->merchantUser, new CreateListingData(
            productVariantId: $product->variants->first()->id,
            price: 2500.00,
            colorStocks: [
                ['variant_id' => $product->variants[0]->id, 'stock' => 12],
            ],
        ));

        $listing = Listing::where('store_id', $this->store->id)
            ->where('product_variant_id', $product->variants[0]->id)
            ->first();

        $response = $this->postJson(route('cart.items.store'), [
            'listing_id' => $listing->public_id,
            'selected_color' => ['name' => 'AvailableColor', 'hex' => '#333333'],
            'quantity' => 2,
        ]);

        $response->assertOk();
        $this->assertEquals(2, $response->json('data.count'));
    }

    public function test_cancellation_restores_color_specific_inventory(): void
    {
        $colors = [
            ['name' => 'Red', 'hex' => '#FF0000', 'stock' => 5],
        ];

        $proposeAction = app(ProposeProduct::class);
        $product = $proposeAction->execute($this->merchant, $this->merchantUser, [
            'primary_category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'name_ar' => 'هاتف أحمر للإلغاء',
            'name_en' => 'Red Cancel Phone',
            'colors' => $colors,
        ]);
        $product->update(['catalog_status' => CatalogStatus::Active]);

        $createListingAction = app(CreateListing::class);
        $createListingAction->execute($this->store, $this->merchantUser, new CreateListingData(
            productVariantId: $product->variants->first()->id,
            price: 3000.00,
            colorStocks: [
                ['variant_id' => $product->variants[0]->id, 'stock' => 5],
            ],
        ));

        $listing = Listing::where('store_id', $this->store->id)
            ->where('product_variant_id', $product->variants[0]->id)
            ->first();

        // Simulate order placement: stock decremented from 5 to 3
        $listing->decrement('stock_quantity', 2);
        $this->assertEquals(3, $listing->fresh()->stock_quantity);

        $customerUser = User::factory()->create();
        $order = Order::create([
            'public_id' => (string) Str::ulid(),
            'order_number' => 'ORD-'.Str::random(8),
            'customer_id' => $customerUser->id,
            'subtotal' => 6000.00,
            'total_amount' => 6000.00,
            'payment_status' => 'pending',
            'status' => 'processing',
        ]);

        $suborder = Suborder::create([
            'public_id' => (string) Str::ulid(),
            'order_id' => $order->id,
            'merchant_id' => $this->merchant->id,
            'store_id' => $this->store->id,
            'suborder_number' => 'SUB-'.Str::random(8),
            'subtotal' => 6000.00,
            'total_amount' => 6000.00,
            'status' => 'pending',
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'suborder_id' => $suborder->id,
            'listing_id' => $listing->id,
            'product_name_ar' => 'هاتف أحمر',
            'product_name_en' => 'Red Phone',
            'unit_price' => 3000.00,
            'quantity' => 2,
            'total_price' => 6000.00,
            'selected_color' => ['name' => 'Red', 'hex' => '#FF0000'],
        ]);

        // Cancel suborder via CustomerOrderActionService
        $actionService = app(CustomerOrderActionService::class);
        $actionService->cancelSuborder($order, $suborder, $customerUser, 'Changed mind');

        // Stock must be restored to 5
        $this->assertEquals(5, $listing->fresh()->stock_quantity);
    }
}
