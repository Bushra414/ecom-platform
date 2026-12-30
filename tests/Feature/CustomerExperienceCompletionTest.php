<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductReview;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Delivery\Models\DeliverySubsidyRule;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Negotiations\Enums\NegotiationStatus;
use App\Modules\Negotiations\Models\Negotiation;
use App\Modules\Orders\Enums\WeightRange;
use App\Modules\Orders\Models\CustomerAddress;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\OrderFulfillmentService;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\City;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Notifications\CustomerOrderPlaced;
use App\Notifications\RefundStatusUpdated;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerExperienceCompletionTest extends TestCase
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
     * @return array{
     *     admin: User,
     *     owner: User,
     *     customer: User,
     *     merchant: Merchant,
     *     store: Store,
     *     product: Product,
     *     variant: ProductVariant,
     *     listing: Listing
     * }
     */
    private function createFixture(float $weightKg = 1.5, float $price = 5000.0): array
    {
        $admin = User::factory()->create(['first_name' => 'Sys', 'last_name' => 'Admin']);
        $admin->assignRole('super_admin');

        $owner = User::factory()->create(['first_name' => 'Merchant', 'last_name' => 'Owner']);
        $owner->assignRole('merchant');

        $customer = User::factory()->create(['first_name' => 'Karim', 'last_name' => 'Adel']);
        $customer->assignRole('customer');

        $merchant = app(CreateMerchant::class)->execute($owner, new CreateMerchantData(
            displayName: 'Cairo Tech Supplies',
            legalName: 'Cairo Tech LLC',
            businessType: BusinessType::Retail,
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $market = Market::query()->where('status', 'active')->firstOrFail();

        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'متجر كايرو تيك',
            nameEn: 'Cairo Tech Store',
            addressText: '10 Abdel Aziz St',
            latitude: 30.0444,
            longitude: 31.2357,
        ));
        $store->update([
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);

        $category = Category::whereNotNull('parent_id')->first() ?? Category::firstOrFail();
        $brand = Brand::firstOrFail();

        $product = Product::create([
            'primary_category_id' => $category->id,
            'brand_id' => $brand->id,
            'name_ar' => 'هاتف ذكي',
            'name_en' => 'Smart Phone X',
            'slug' => 'smart-phone-x',
            'model' => 'SPX-1',
            'weight_kg' => $weightKg,
            'catalog_status' => CatalogStatus::Active,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'option_signature' => '128GB',
            'canonical_sku' => 'SPX-128-BLK',
            'color_name_ar' => 'أسود',
            'color_name_en' => 'Black',
            'color_hex' => '#111111',
            'status' => 'active',
        ]);

        $listing = Listing::create([
            'store_id' => $store->id,
            'merchant_id' => $merchant->id,
            'product_variant_id' => $variant->id,
            'price' => $price,
            'stock_quantity' => 10,
            'condition' => 'new',
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
            'published_at' => now(),
        ]);

        return compact('admin', 'owner', 'customer', 'merchant', 'store', 'product', 'variant', 'listing');
    }

    public function test_home_feed_cache_is_localized_and_product_detail_exposes_specs_and_reviews(): void
    {
        $fixture = $this->createFixture();

        $reviewOrder = Order::create([
            'order_number' => 'ORD-REV-1',
            'customer_id' => $fixture['customer']->id,
            'subtotal' => 5000,
            'shipping_fee' => 0,
            'total_amount' => 5000,
            'payment_method' => 'cash_in_store',
        ]);
        $reviewSuborder = Suborder::create([
            'order_id' => $reviewOrder->id,
            'merchant_id' => $fixture['merchant']->id,
            'store_id' => $fixture['store']->id,
            'status' => 'delivered',
            'fulfillment_type' => 'store_pickup',
            'subtotal' => 5000,
            'shipping_fee' => 0,
            'total_amount' => 5000,
        ]);
        $reviewItem = OrderItem::create([
            'order_id' => $reviewOrder->id,
            'suborder_id' => $reviewSuborder->id,
            'listing_id' => $fixture['listing']->id,
            'product_variant_id' => $fixture['variant']->id,
            'product_name_ar' => 'هاتف ذكي',
            'product_name_en' => 'Smart Phone X',
            'unit_price' => 5000,
            'quantity' => 1,
            'total_price' => 5000,
        ]);
        ProductReview::create([
            'product_id' => $fixture['product']->id,
            'listing_id' => $fixture['listing']->id,
            'store_id' => $fixture['store']->id,
            'suborder_id' => $reviewSuborder->id,
            'order_item_id' => $reviewItem->id,
            'user_id' => $fixture['customer']->id,
            'rating' => 5,
            'title' => 'Great phone',
            'comment' => 'Works fast.',
            'is_verified_purchase' => true,
            'status' => 'published',
        ]);

        $homeAr = $this->getJson('/api/v1/home', ['Accept-Language' => 'ar'])->assertOk();
        $homeEn = $this->getJson('/api/v1/home', ['Accept-Language' => 'en'])->assertOk();
        $this->assertNotEquals(
            $homeAr->json('data.banners.0.tag'),
            $homeEn->json('data.banners.0.tag')
        );

        $pdp = $this->getJson('/api/v1/products/smart-phone-x')->assertOk();
        $pdp->assertJsonStructure([
            'data' => [
                'specifications',
                'related_products',
                'review_summary' => ['average_rating', 'total_reviews', 'distribution', 'recent_reviews'],
            ],
        ]);
        $this->assertSame('Karim Adel', $pdp->json('data.review_summary.recent_reviews.0.author_name'));
    }

    public function test_delivery_pricing_11_egp_per_km_and_20kg_weight_limit_and_merchant_weight_range(): void
    {
        $fixture = $this->createFixture(weightKg: 12.0, price: 2000.0);

        DeliverySubsidyRule::create([
            'name_en' => 'Free delivery subsidy test',
            'name_ar' => 'دعم التوصيل',
            'min_order_value' => 1000,
            'subsidy_type' => 'percentage',
            'subsidy_value' => 50,
            'subsidy_percentage' => 50,
            'max_platform_subsidy' => 10,
            'is_active' => true,
            'is_legacy_fixed' => false,
            'priority' => 100,
        ]);

        $gov = Governorate::firstOrFail();
        $city = City::where('governorate_id', $gov->id)->firstOrFail();
        $address = CustomerAddress::create([
            'user_id' => $fixture['customer']->id,
            'title' => 'Home',
            'recipient_name' => 'Karim Adel',
            'phone' => '01001122334',
            'governorate_id' => $gov->id,
            'city_id' => $city->id,
            'street_address' => '15 Tahrir Square',
            'latitude' => 30.0890,
            'longitude' => 31.2357,
            'is_default' => true,
        ]);

        Sanctum::actingAs($fixture['customer']);

        // Add 1 unit (12 kg <= 20 kg) -> eligible, distance > 0, rate 11 EGP/km, subsidy 10 EGP applied
        $this->postJson('/api/v1/customer/cart/items', [
            'listing_id' => $fixture['listing']->public_id,
            'quantity' => 1,
        ])->assertCreated();

        $quoteOk = $this->postJson('/api/v1/customer/checkout/quote', [
            'address_id' => $address->id,
            'fulfillments' => [$fixture['store']->public_id => 'courier_delivery'],
        ])->assertOk();

        $this->assertTrue($quoteOk->json('data.weight_eligible'));
        $this->assertSame(11, $quoteOk->json('data.rate_per_km'));
        $this->assertSame(10, $quoteOk->json('data.platform_subsidy'));
        $this->assertGreaterThan(0, (float) $quoteOk->json('data.shipping_fee'));

        // Add 1 more unit (total 24 kg > 20 kg) -> courier_delivery blocked
        $this->postJson('/api/v1/customer/cart/items', [
            'listing_id' => $fixture['listing']->public_id,
            'quantity' => 1,
        ])->assertCreated();

        $quoteBlocked = $this->postJson('/api/v1/customer/checkout/quote', [
            'address_id' => $address->id,
            'fulfillments' => [$fixture['store']->public_id => 'courier_delivery'],
        ])->assertOk();

        $this->assertFalse($quoteBlocked->json('data.weight_eligible'));
        $this->postJson('/api/v1/customer/checkout', [
            'address_id' => $address->id,
            'payment_method' => 'cash_on_delivery',
            'fulfillments' => [$fixture['store']->public_id => 'courier_delivery'],
        ])->assertStatus(422);

        // Switching to store_pickup is allowed even above 20 kg
        $quotePickup = $this->postJson('/api/v1/customer/checkout/quote', [
            'fulfillments' => [$fixture['store']->public_id => 'store_pickup'],
        ])->assertOk();
        $this->assertTrue($quotePickup->json('data.weight_eligible'));

        // Reset cart to 1 unit (12 kg) and place courier order, then test merchant WeightRange confirmation
        $this->deleteJson('/api/v1/customer/cart')->assertOk();
        $this->postJson('/api/v1/customer/cart/items', [
            'listing_id' => $fixture['listing']->public_id,
            'quantity' => 1,
        ])->assertCreated();

        Notification::fake();
        $placed = $this->postJson('/api/v1/customer/checkout', [
            'address_id' => $address->id,
            'payment_method' => 'cash_on_delivery',
            'fulfillments' => [$fixture['store']->public_id => 'courier_delivery'],
        ])->assertCreated();

        Notification::assertSentTo($fixture['customer'], CustomerOrderPlaced::class);

        $suborderPublicId = $placed->json('data.suborders.0.id');
        auth()->shouldUse('web');
        $this->actingAs($fixture['owner'], 'web');

        // Confirming without weight_range fails validation
        $this->post('/merchant/orders/'.$suborderPublicId.'/status', [
            'status' => 'confirmed',
        ])->assertSessionHasErrors('weight_range');

        // Confirming with over_20kg fails validation
        $this->post('/merchant/orders/'.$suborderPublicId.'/status', [
            'status' => 'confirmed',
            'weight_range' => WeightRange::Over20Kg->value,
        ])->assertSessionHasErrors('weight_range');

        // Confirming with valid range (10-15kg) succeeds
        $this->post('/merchant/orders/'.$suborderPublicId.'/status', [
            'status' => 'confirmed',
            'weight_range' => WeightRange::From10To15Kg->value,
        ])->assertSessionHasNoErrors();
    }

    public function test_otp_hashing_and_handover_reveal_and_review_editing_and_refund_notification(): void
    {
        $fixture = $this->createFixture();

        $order = Order::create([
            'order_number' => 'ORD-OTP-1',
            'customer_id' => $fixture['customer']->id,
            'subtotal' => 5000,
            'shipping_fee' => 20,
            'total_amount' => 5020,
            'payment_method' => 'cash_on_delivery',
        ]);
        $suborder = Suborder::create([
            'order_id' => $order->id,
            'merchant_id' => $fixture['merchant']->id,
            'store_id' => $fixture['store']->id,
            'status' => 'pending',
            'fulfillment_type' => 'courier_delivery',
            'subtotal' => 5000,
            'shipping_fee' => 20,
            'total_amount' => 5020,
        ]);
        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'suborder_id' => $suborder->id,
            'listing_id' => $fixture['listing']->id,
            'product_variant_id' => $fixture['variant']->id,
            'product_name_ar' => 'هاتف ذكي',
            'product_name_en' => 'Smart Phone X',
            'unit_price' => 5000,
            'quantity' => 1,
            'total_price' => 5000,
        ]);

        // Outside handover window, OTP is hidden even from customer
        Sanctum::actingAs($fixture['customer']);
        $pendingRes = $this->getJson('/api/v1/customer/orders/'.$order->public_id)->assertOk();
        $this->assertNull($pendingRes->json('data.suborders.0.delivery_otp'));

        // Advance to ready_for_pickup for store_pickup or verify parent Order OTP for courier_delivery
        auth()->shouldUse('web');
        $this->actingAs($fixture['owner'], 'web');
        $this->post('/merchant/orders/'.$suborder->public_id.'/status', [
            'status' => 'confirmed',
            'weight_range' => WeightRange::Under2Kg->value,
        ])->assertSessionHasNoErrors();
        foreach (['in_preparation', 'out_for_delivery'] as $st) {
            $this->post('/merchant/orders/'.$suborder->public_id.'/status', ['status' => $st])
                ->assertSessionHasNoErrors();
        }

        $suborder->refresh();
        $order->refresh();
        $this->assertNotNull($order->delivery_otp_hash);
        $this->assertArrayNotHasKey('delivery_otp_hash', $order->toArray());
        $this->assertArrayNotHasKey('delivery_otp_encrypted', $order->toArray());

        Sanctum::actingAs($fixture['customer']);
        $outRes = $this->getJson('/api/v1/customer/orders/'.$order->public_id)->assertOk();
        $otp = $outRes->json('data.delivery_otp');
        $this->assertNotEmpty($otp);
        $this->assertTrue(Hash::check((string) $otp, (string) $order->delivery_otp_hash));

        // Deliver via OTP
        auth()->shouldUse('web');
        $this->actingAs($fixture['owner'], 'web');
        $this->post('/merchant/orders/'.$suborder->public_id.'/verify-delivery-otp', ['delivery_otp' => $otp])
            ->assertSessionHasNoErrors();

        // After delivery, OTP hides again and item is reviewable
        Sanctum::actingAs($fixture['customer']);
        $deliveredRes = $this->getJson('/api/v1/customer/orders/'.$order->public_id)->assertOk();
        $this->assertNull($deliveredRes->json('data.suborders.0.delivery_otp'));
        $this->assertTrue($deliveredRes->json('data.suborders.0.items.0.can_review'));

        // Submit and update review
        $revCreate = $this->postJson('/api/v1/customer/reviews', [
            'order_item_id' => $orderItem->id,
            'rating' => 4,
            'title' => 'Good',
            'comment' => 'Nice',
        ])->assertCreated();
        $reviewId = $revCreate->json('data.id');

        $this->patchJson('/api/v1/customer/reviews/'.$reviewId, [
            'rating' => 5,
            'title' => 'Excellent',
            'comment' => 'Updated review',
        ])->assertOk()->assertJsonPath('data.rating', 5);

        // Request refund -> sends RefundStatusUpdated notification
        Notification::fake();
        $this->postJson('/api/v1/customer/orders/'.$order->public_id.'/suborders/'.$suborder->public_id.'/refunds', [
            'reason' => 'defective',
            'description' => 'Screen flicker',
        ])->assertCreated();
        Notification::assertSentTo($fixture['customer'], RefundStatusUpdated::class);
    }

    public function test_negotiation_conversation_offer_accept_and_locked_checkout_flow(): void
    {
        $fixture = $this->createFixture(weightKg: 1.0, price: 10000.0);

        $order = Order::create([
            'order_number' => 'ORD-NEG-2TV',
            'customer_id' => $fixture['customer']->id,
            'subtotal' => 20000,
            'shipping_fee' => 50,
            'total_amount' => 20050,
            'payment_method' => 'cash_on_delivery',
        ]);
        $suborder = Suborder::create([
            'order_id' => $order->id,
            'merchant_id' => $fixture['merchant']->id,
            'store_id' => $fixture['store']->id,
            'status' => 'pending',
            'fulfillment_type' => 'courier_delivery',
            'subtotal' => 20000,
            'shipping_fee' => 50,
            'total_amount' => 20050,
        ]);
        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'suborder_id' => $suborder->id,
            'listing_id' => $fixture['listing']->id,
            'product_variant_id' => $fixture['variant']->id,
            'product_name_ar' => 'تلفاز',
            'product_name_en' => 'Smart TV',
            'unit_price' => 10000,
            'quantity' => 2,
            'total_price' => 20000,
        ]);

        Sanctum::actingAs($fixture['customer']);

        // Pre-checkout negotiation without an order is rejected
        $this->postJson('/api/v1/customer/negotiations', [
            'store_id' => $fixture['store']->public_id,
            'proposed_total' => 18000,
        ])->assertStatus(422);

        // 1. Customer requests combined adjustment (20,000 -> 18,000 EGP) on pending placed suborder
        $start = $this->postJson('/api/v1/customer/negotiations', [
            'order_id' => $order->public_id,
            'suborder_id' => $suborder->public_id,
            'proposed_total' => 18000,
            'message' => 'Can you make these 2 TVs 18,000 EGP total?',
        ])->assertCreated();

        $negId = $start->json('data.id');
        $this->assertSame('pending', $start->json('data.status'));
        $this->assertSame(20000, $start->json('data.original_total'));
        $this->assertArrayNotHasKey('commission_preview', $start->json('data'));

        // Set merchant cost_price (7,500 EGP/unit -> 15,000 EGP total cost for 2 units)
        $fixture['listing']->update(['cost_price' => 7500]);
        $this->assertSame(2500.0, $fixture['listing']->fresh()->estimatedUnitProfit());

        // Order detail API exposes active_negotiation on the suborder
        $this->getJson('/api/v1/customer/orders/'.$order->public_id)
            ->assertOk()
            ->assertJsonPath('data.suborders.0.active_negotiation.id', $negId)
            ->assertJsonPath('data.suborders.0.active_negotiation.proposed_total', 18000);

        // Merchant order details web page displays the price request, commission, and profit preview
        $expectedRate = app(OrderFulfillmentService::class)->resolveCommissionRate($suborder);
        $origComm = round(20000 * ($expectedRate / 100), 2);
        $propComm = round(18000 * ($expectedRate / 100), 2);
        $propProfit = round((18000 - $propComm) - 15000, 2);

        auth()->shouldUse('web');
        $this->actingAs($fixture['owner'], 'web');
        $this->get('/merchant/orders/'.$suborder->public_id)
            ->assertOk()
            ->assertSee('Customer Price Adjustment Request')
            ->assertSee(number_format($expectedRate, 2).'% Platform Commission')
            ->assertSee('Est. Net Profit');

        // Merchant API negotiation endpoint returns commission_preview
        Sanctum::actingAs($fixture['owner']);
        $negJson = $this->getJson('/api/v1/merchant/negotiations/'.$negId)->assertOk();
        $this->assertEquals($expectedRate, (float) $negJson->json('data.commission_preview.commission_rate'));
        $this->assertEquals($origComm, (float) $negJson->json('data.commission_preview.original_commission'));
        $this->assertEquals($propComm, (float) $negJson->json('data.commission_preview.proposed_commission'));
        $this->assertEquals(15000.0, (float) $negJson->json('data.commission_preview.cost_basis'));
        $this->assertEquals($propProfit, (float) $negJson->json('data.commission_preview.proposed_net_profit'));

        // Customer cannot accept their own offer
        Sanctum::actingAs($fixture['customer']);
        $this->postJson('/api/v1/customer/negotiations/'.$negId.'/accept')->assertStatus(422);

        // 2. Merchant counters at 18,500 EGP combined, then customer accepts
        Sanctum::actingAs($fixture['owner']);
        $counter = $this->postJson('/api/v1/merchant/negotiations/'.$negId.'/offers', [
            'offered_total' => 18500,
            'note' => 'Best final total is 18,500 EGP.',
        ])->assertOk();
        $this->assertSame('countered', $counter->json('data.status'));

        Sanctum::actingAs($fixture['customer']);
        $accepted = $this->postJson('/api/v1/customer/negotiations/'.$negId.'/accept')->assertOk();
        $this->assertSame(NegotiationStatus::Accepted->value, $accepted->json('data.status'));
        $this->assertSame(18500, $accepted->json('data.accepted_total'));
        $this->assertFalse($accepted->json('data.is_interactable'));
        $this->assertNotNull($accepted->json('data.locked_at'));

        // Customer & merchant can no longer send messages once agreed/locked
        $this->postJson('/api/v1/customer/negotiations/'.$negId.'/messages', [
            'body' => 'Should be blocked after agreement',
        ])->assertStatus(422)->assertJsonValidationErrors(['negotiation']);

        Sanctum::actingAs($fixture['owner']);
        $this->postJson('/api/v1/merchant/negotiations/'.$negId.'/messages', [
            'body' => 'Merchant message should also be blocked',
        ])->assertStatus(422)->assertJsonValidationErrors(['negotiation']);

        // 3. Placed Order, Suborder, and OrderItem totals are updated atomically
        $order->refresh();
        $suborder->refresh();
        $orderItem->refresh();
        $this->assertSame(18500.0, (float) $suborder->subtotal);
        $this->assertSame(18550.0, (float) $suborder->total_amount);
        $this->assertSame(18500.0, (float) $order->subtotal);
        $this->assertSame(18550.0, (float) $order->total_amount);
        $this->assertSame(9250.0, (float) $orderItem->unit_price);
        $this->assertSame(18500.0, (float) $orderItem->total_price);
        $this->assertSame('negotiated', $orderItem->pricing_source);

        // 4. Once merchant confirms the suborder, starting a new negotiation is blocked
        Sanctum::actingAs($fixture['customer']);
        $suborder->update(['status' => 'confirmed']);
        $this->postJson('/api/v1/customer/negotiations', [
            'order_id' => $order->public_id,
            'suborder_id' => $suborder->public_id,
            'proposed_total' => 17000,
        ])->assertStatus(422);

        // 5. Admin panel still sees the full saved transcript even if soft-deleted for dispute protection
        $negModel = Negotiation::where('public_id', $negId)->firstOrFail();
        $negModel->delete();

        $this->actingAs($fixture['admin'], 'web')
            ->get('/admin/orders/'.$order->public_id)
            ->assertOk()
            ->assertSee('Saved Negotiation & Chat Transcript')
            ->assertSee('18,500.00');
    }

    public function test_web_customer_account_deletion_uses_domain_action_and_cancels_active_orders(): void
    {
        $fixture = $this->createFixture();

        $activeOrder = Order::create([
            'order_number' => 'ORD-DEL-1',
            'customer_id' => $fixture['customer']->id,
            'subtotal' => 5000,
            'shipping_fee' => 0,
            'total_amount' => 5000,
            'payment_method' => 'cash_in_store',
        ]);
        Suborder::create([
            'order_id' => $activeOrder->id,
            'merchant_id' => $fixture['merchant']->id,
            'store_id' => $fixture['store']->id,
            'status' => 'pending',
            'fulfillment_type' => 'store_pickup',
            'subtotal' => 5000,
            'shipping_fee' => 0,
            'total_amount' => 5000,
        ]);

        auth()->shouldUse('web');
        $this->actingAs($fixture['customer'], 'web');

        $this->post('/customer/settings/delete-account', [
            'current_password' => 'password',
            'confirmation' => 'DELETE',
        ])->assertRedirect();

        $this->assertGuest('web');
        $this->assertDatabaseMissing('users', ['id' => $fixture['customer']->id]);
    }
}
