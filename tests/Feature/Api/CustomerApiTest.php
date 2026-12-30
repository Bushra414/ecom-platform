<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerApiTest extends TestCase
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

    /**
     * @return array{customer: User, store: Store, product: Product, variant: ProductVariant, listing: Listing}
     */
    private function createStoreFixture(): array
    {
        $owner = User::factory()->create();
        $owner->assignRole('merchant');

        $customer = User::factory()->create(['name' => 'API Customer']);
        $customer->assignRole('customer');

        $merchant = app(CreateMerchant::class)->execute($owner, new CreateMerchantData(
            displayName: 'API Merchant',
            legalName: 'API Merchant SAE',
            businessType: BusinessType::Retail
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $market = Market::query()->where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'متجر التكنولوجيا',
            nameEn: 'Tech Hub',
            addressText: 'Abdel Aziz'
        ));
        $store->update([
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);

        $category = Category::query()->where('slug', 'mobile-phones')->firstOrFail();
        $product = Product::create([
            'name_ar' => 'ساعة ذكية',
            'name_en' => 'Smart Watch Fit',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'WATCH-FIT-1',
            'status' => 'active',
        ]);
        $listing = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => 2200.00,
            'stock_quantity' => 10,
            'condition' => 'new',
            'status' => 'active',
            'visibility' => ListingVisibility::Public,
        ]);

        return compact('customer', 'store', 'product', 'variant', 'listing');
    }

    public function test_customer_api_requires_authentication_and_customer_role(): void
    {
        $this->getJson(route('api.v1.customer.addresses.index'))
            ->assertUnauthorized();

        $merchantOnly = User::factory()->create();
        $merchantOnly->assignRole('merchant');

        Sanctum::actingAs($merchantOnly);

        $this->getJson(route('api.v1.customer.addresses.index'))
            ->assertForbidden();
    }

    public function test_customer_api_full_address_cart_checkout_order_wishlist_and_reviews_flow(): void
    {
        ['customer' => $customer, 'store' => $store, 'product' => $product, 'variant' => $variant, 'listing' => $listing] = $this->createStoreFixture();
        $governorate = Governorate::query()->with('cities')->firstOrFail();
        $city = $governorate->cities->first();

        Sanctum::actingAs($customer);

        // 1. Address Book CRUD
        $addrRes = $this->postJson(route('api.v1.customer.addresses.store'), [
            'title' => 'Cairo Flat',
            'recipient_name' => 'Omar Khaled',
            'phone' => '01022334455',
            'governorate_id' => $governorate->id,
            'city_id' => $city?->id,
            'street_address' => '8 Talaat Harb',
            'is_default' => true,
        ])->assertCreated();

        $addressId = $addrRes->json('data.id');
        $this->getJson(route('api.v1.customer.addresses.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // 2. Cart Operations
        $cartAdd = $this->postJson(route('api.v1.customer.cart.items.store'), [
            'listing_id' => $listing->public_id,
            'quantity' => 2,
        ])->assertCreated();

        $cartAdd->assertJsonPath('data.item_count', 2);
        $cartItemId = $cartAdd->json('data.stores.0.items.0.id');

        $this->patchJson(route('api.v1.customer.cart.items.update', $cartItemId), [
            'quantity' => 1,
        ])->assertOk()
            ->assertJsonPath('data.item_count', 1);

        // 3. Checkout Quote & Place Order (subtotal 2200 >= 2000 free shipping threshold; COD fee 12 EGP)
        $this->postJson(route('api.v1.customer.checkout.quote'), [
            'address_id' => $addressId,
            'fulfillments' => [$store->public_id => 'courier_delivery'],
        ])->assertOk()
            ->assertJsonPath('data.subtotal', 2200)
            ->assertJsonPath('data.shipping_fee', 0);

        $orderRes = $this->postJson(route('api.v1.customer.checkout.store'), [
            'address_id' => $addressId,
            'fulfillments' => [$store->public_id => 'courier_delivery'],
            'payment_method' => 'cash_on_delivery',
        ])->assertCreated();

        $orderPublicId = $orderRes->json('data.id');
        $suborderPublicId = $orderRes->json('data.suborders.0.id');
        $this->assertEquals(2212, $orderRes->json('data.total_amount'));

        // 4. Orders Show & Suborder Cancel
        $this->getJson(route('api.v1.customer.orders.show', $orderPublicId))
            ->assertOk()
            ->assertJsonPath('data.id', $orderPublicId);

        $this->postJson(route('api.v1.customer.orders.suborders.cancel', [$orderPublicId, $suborderPublicId]), [
            'reason' => 'Changed plan via API',
        ])->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        // 5. Wishlist Toggle & Index
        $this->postJson(route('api.v1.customer.wishlist.toggle'), [
            'product_id' => $product->public_id,
            'listing_id' => $listing->public_id,
        ])->assertOk()
            ->assertJsonPath('data.saved', true);

        $this->getJson(route('api.v1.customer.wishlist.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // 6. Verified Review + Public Product Reviews Endpoint
        $deliveredOrder = Order::create([
            'customer_id' => $customer->id,
            'order_number' => 'ORD-API-DEL',
            'status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash_on_delivery',
            'subtotal' => 2200.00,
            'shipping_fee' => 0,
            'total_amount' => 2200.00,
        ]);
        $deliveredSuborder = Suborder::create([
            'order_id' => $deliveredOrder->id,
            'merchant_id' => $store->merchant_id,
            'store_id' => $store->id,
            'suborder_number' => 'SUB-API-DEL',
            'status' => 'delivered',
            'subtotal' => 2200.00,
            'shipping_fee' => 0,
            'total_amount' => 2200.00,
        ]);
        $deliveredItem = OrderItem::create([
            'order_id' => $deliveredOrder->id,
            'suborder_id' => $deliveredSuborder->id,
            'listing_id' => $listing->id,
            'product_variant_id' => $variant->id,
            'product_name_ar' => $product->name_ar,
            'product_name_en' => $product->name_en,
            'unit_price' => 2200.00,
            'quantity' => 1,
            'total_price' => 2200.00,
        ]);

        $reviewRes = $this->postJson(route('api.v1.customer.reviews.store'), [
            'order_item_id' => $deliveredItem->id,
            'rating' => 5,
            'title' => 'Fast delivery',
            'comment' => 'Great watch.',
        ])->assertCreated();

        $reviewId = $reviewRes->json('data.id');

        $this->getJson(route('api.v1.products.reviews.index', $product))
            ->assertOk()
            ->assertJsonPath('data.average_rating', 5)
            ->assertJsonPath('data.total_reviews', 1);

        $this->deleteJson(route('api.v1.customer.reviews.destroy', $reviewId))
            ->assertOk();
    }
}
