<?php

namespace Tests\Feature\Store;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Delivery\Enums\FuelType;
use App\Modules\Delivery\Models\DeliveryPricingConfig;
use App\Modules\Delivery\Models\VehicleType;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\InventoryMovement;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Orders\Enums\PaymentMethod;
use App\Modules\Orders\Models\Cart;
use App\Modules\Orders\Models\CustomerAddress;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\CartService;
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
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CartAndCheckoutTest extends TestCase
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
     * @return array{listingA: Listing, listingB: Listing, storeA: Store, storeB: Store}
     */
    private function createTwoStoreListings(): array
    {
        $owner = User::factory()->create();
        $owner->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($owner, new CreateMerchantData(
            displayName: 'Nile Electronics',
            legalName: 'Nile Electronics LLC',
            businessType: BusinessType::Retail
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $market = Market::query()->where('status', 'active')->firstOrFail();

        $storeA = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'فرع وسط البلد',
            nameEn: 'Downtown Branch',
            addressText: 'Abdel Aziz St'
        ));
        $storeA->update([
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);
        $storeA->location()->update(['latitude' => 30.0510, 'longitude' => 31.2460]);

        $storeB = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'فرع المعادي',
            nameEn: 'Maadi Branch',
            addressText: 'Maadi Degla'
        ));
        $storeB->update([
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);
        $storeB->location()->update(['latitude' => 29.9602, 'longitude' => 31.2569]);

        $category = Category::query()->where('slug', 'mobile-phones')->firstOrFail();
        $product = Product::create([
            'name_ar' => 'سماعة بلوتوث',
            'name_en' => 'Wireless Earbuds',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'EARBUDS-PRO-1',
            'status' => 'active',
        ]);

        $listingA = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $storeA->id,
            'product_variant_id' => $variant->id,
            'price' => 500.00,
            'stock_quantity' => 5,
            'condition' => 'new',
            'status' => 'active',
            'visibility' => ListingVisibility::Public,
        ]);

        $listingB = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $storeB->id,
            'product_variant_id' => $variant->id,
            'price' => 300.00,
            'stock_quantity' => 8,
            'condition' => 'new',
            'status' => 'active',
            'visibility' => ListingVisibility::Public,
        ]);

        return [
            'listingA' => $listingA,
            'listingB' => $listingB,
            'storeA' => $storeA,
            'storeB' => $storeB,
        ];
    }

    public function test_guest_cart_operations_and_merge_on_customer_login(): void
    {
        ['listingA' => $listingA] = $this->createTwoStoreListings();

        // Add item as guest
        $this->post(route('cart.items.store'), [
            'listing_id' => $listingA->public_id,
            'quantity' => 2,
        ])->assertRedirect();

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Wireless Earbuds')
            ->assertSee('1,000.00');

        // Exceeding stock quantity fails validation
        $cartItem = Cart::query()->firstOrFail()->items()->firstOrFail();
        $this->patch(route('cart.items.update', $cartItem->id), [
            'quantity' => 99,
        ])->assertSessionHasErrors('quantity');

        // Login merges guest cart items into authenticated user cart
        $customer = User::factory()->create([
            'email' => 'buyer@shaabyati.test',
            'password_hash' => Hash::make('SecretPass123!'),
        ]);
        $customer->assignRole('customer');

        $this->post('/login', [
            'identifier' => 'buyer@shaabyati.test',
            'password' => 'SecretPass123!',
        ])->assertRedirect(route('customer.dashboard'));

        $userCart = app(CartService::class)->resolveCart($customer);
        $this->assertSame(2, $userCart->items()->sum('quantity'));
        $this->assertDatabaseMissing('carts', ['user_id' => null]);
    }

    public function test_guest_cart_merges_on_customer_registration(): void
    {
        ['listingA' => $listingA] = $this->createTwoStoreListings();

        $this->post(route('cart.items.store'), [
            'listing_id' => $listingA->public_id,
            'quantity' => 1,
        ])->assertRedirect();

        $this->post('/register', [
            'name' => 'New Guest Shopper',
            'email' => 'guest.merge@shaabyati.test',
            'phone' => '+201055443399',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
        ])->assertRedirect(route('customer.dashboard'));

        $newUser = User::query()->where('email', 'guest.merge@shaabyati.test')->firstOrFail();
        $userCart = app(CartService::class)->resolveCart($newUser);
        $this->assertSame(1, $userCart->items()->sum('quantity'));
    }

    public function test_delivery_location_selector_updates_header_session_label(): void
    {
        $governorate = Governorate::query()->with('cities')->firstOrFail();
        $city = $governorate->cities->firstOrFail();

        $this->post(route('store.delivery_location.update'), [
            'governorate_id' => $governorate->id,
            'city_id' => $city->id,
        ])->assertRedirect();

        $this->get(route('store.index'))
            ->assertOk()
            ->assertSee($city->name_en);
    }

    public function test_atomic_multi_store_checkout_with_distance_pricing_and_stock_deduction(): void
    {
        ['listingA' => $listingA, 'listingB' => $listingB, 'storeA' => $storeA, 'storeB' => $storeB] = $this->createTwoStoreListings();

        VehicleType::create([
            'name_ar' => 'موتوسيكل',
            'name_en' => 'Motorcycle',
            'fuel_type' => FuelType::Petrol,
            'avg_consumption_per_100km' => 3.5,
            'fuel_price_reference' => 15.00,
            'maintenance_cost_per_km' => 0.40,
            'other_operating_cost_per_km' => 0.20,
            'max_weight_kg' => 20,
            'max_length_cm' => 40,
            'max_width_cm' => 40,
            'max_height_cm' => 40,
            'base_compensation' => 25.00,
            'is_active' => true,
        ]);

        DeliveryPricingConfig::create([
            'name' => 'Standard Moto Pricing',
            'fuel_type' => FuelType::Petrol,
            'fuel_price_per_liter' => 15.00,
            'base_charge' => 25.00,
            'time_compensation_per_minute' => 0.50,
            'handling_charge' => 5.00,
            'min_suggested_price' => 30.00,
            'is_active' => true,
        ]);

        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $governorate = Governorate::query()->with('cities')->firstOrFail();

        $address = CustomerAddress::create([
            'user_id' => $customer->id,
            'title' => 'Maadi Home',
            'recipient_name' => 'Sara Hassan',
            'phone' => '01055566677',
            'governorate_id' => $governorate->id,
            'city_id' => $governorate->cities->first()?->id,
            'street_address' => '12 Road 9, Maadi',
            'latitude' => 30.0444,
            'longitude' => 31.2357,
            'is_default' => true,
        ]);

        $this->actingAs($customer)->postJson(route('cart.items.store'), [
            'listing_id' => $listingA->public_id,
            'quantity' => 2,
        ])->assertOk();

        $this->actingAs($customer)->postJson(route('cart.items.store'), [
            'listing_id' => $listingB->public_id,
            'quantity' => 1,
        ])->assertOk();

        // Quote: Store A uses courier_delivery (distance pricing), Store B uses store_pickup (free)
        $quoteRes = $this->actingAs($customer)->postJson(route('checkout.quote'), [
            'address_id' => $address->id,
            'fulfillments' => [
                $storeA->public_id => 'courier_delivery',
                $storeB->public_id => 'store_pickup',
            ],
        ])->assertOk();

        $quoteRes->assertJsonPath('data.subtotal', 1300);
        $this->assertGreaterThan(0, (float) $quoteRes->json('data.shipping_fee'));
        $this->assertNotContains('cash_in_store', collect($quoteRes->json('data.allowed_payment_methods'))->pluck('value')->all());

        // Attempting cash_in_store when Store A is courier_delivery must fail validation
        $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $address->id,
            'fulfillments' => [
                $storeA->public_id => 'courier_delivery',
                $storeB->public_id => 'store_pickup',
            ],
            'payment_method' => PaymentMethod::CashInStore->value,
        ])->assertSessionHasErrors('payment_method');

        // Place valid Cash on Delivery multi-store order
        $response = $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => $address->id,
            'fulfillments' => [
                $storeA->public_id => 'courier_delivery',
                $storeB->public_id => 'store_pickup',
            ],
            'payment_method' => PaymentMethod::CashOnDelivery->value,
            'customer_notes' => 'Call on arrival',
        ]);

        $order = Order::query()->where('customer_id', $customer->id)->firstOrFail();
        $response->assertRedirect(route('checkout.confirmation', $order->public_id));

        $this->assertSame('cash_on_delivery', $order->payment_method);
        $this->assertEqualsWithDelta(1300.0, (float) $order->subtotal, 0.01);
        $this->assertCount(2, $order->suborders);

        $subA = $order->suborders()->where('store_id', $storeA->id)->firstOrFail();
        $subB = $order->suborders()->where('store_id', $storeB->id)->firstOrFail();

        $this->assertNotNull($subA->delivery_price_estimate_id);
        $this->assertSame('store_pickup', $subB->fulfillment_type);
        $this->assertNotEmpty($subB->pickup_code);
        $this->assertEquals(0.0, (float) $subB->shipping_fee);

        // Stock decremented and inventory sale movements recorded
        $this->assertSame(3, $listingA->fresh()->stock_quantity);
        $this->assertSame(7, $listingB->fresh()->stock_quantity);
        $this->assertSame(2, InventoryMovement::query()->where('change_type', 'sale')->count());

        // Cart cleared after checkout
        $this->assertSame(0, app(CartService::class)->resolveCart($customer)->items()->count());

        // Confirmation page renders for owner, 404 for another customer
        $this->actingAs($customer)
            ->get(route('checkout.confirmation', $order->public_id))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee($subB->pickup_code);

        $otherUser = User::factory()->create();
        $otherUser->assignRole('customer');
        $this->actingAs($otherUser)
            ->get(route('checkout.confirmation', $order->public_id))
            ->assertNotFound();
    }

    public function test_all_store_pickup_order_allows_cash_in_store_without_shipping_address(): void
    {
        ['listingA' => $listingA, 'storeA' => $storeA] = $this->createTwoStoreListings();

        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($customer)->postJson(route('cart.items.store'), [
            'listing_id' => $listingA->public_id,
            'quantity' => 1,
        ])->assertOk();

        $this->actingAs($customer)->post(route('checkout.store'), [
            'fulfillments' => [
                $storeA->public_id => 'store_pickup',
            ],
            'payment_method' => PaymentMethod::CashInStore->value,
        ])->assertRedirect();

        $order = Order::query()->where('customer_id', $customer->id)->firstOrFail();
        $this->assertSame('cash_in_store', $order->payment_method);
        $this->assertEquals(0.0, (float) $order->shipping_fee);
    }
}
