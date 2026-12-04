<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\InventoryMovement;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingMedia;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Enums\LedgerEntryType;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\CustomerAddress;
use App\Modules\Orders\Models\MerchantFinancialLedger;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\RefundRequest;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderingAndRefundAuditTest extends TestCase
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

    private function actingAsWeb(User $user): self
    {
        auth()->shouldUse('web');

        return $this->actingAs($user, 'web');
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
    private function createMarketplaceFixture(): array
    {
        $admin = User::factory()->create(['name' => 'Audit Admin']);
        $admin->assignRole('super_admin');

        $owner = User::factory()->create(['name' => 'Audit Merchant']);
        $owner->assignRole('merchant');

        $customer = User::factory()->create(['name' => 'Audit Customer']);
        $customer->assignRole('customer');

        $merchant = app(CreateMerchant::class)->execute($owner, new CreateMerchantData(
            displayName: 'Cairo Gadgets',
            legalName: 'Cairo Gadgets SAE',
            businessType: BusinessType::Retail,
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $market = Market::query()->where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'متجر وسط البلد',
            nameEn: 'Downtown Gadgets',
            addressText: '12 Abdel Aziz St',
            latitude: 30.0444,
            longitude: 31.2357,
        ));
        $store->update([
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);

        $category = Category::query()->where('slug', 'mobile-phones')->firstOrFail();
        $product = Product::create([
            'name_ar' => 'سماعة ذكية',
            'name_en' => 'Smart Earphones Pro',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'EAR-PRO-MIDNIGHT',
            'color_name_ar' => 'أسود ليلي',
            'color_name_en' => 'Midnight Black',
            'color_hex' => '#111827',
            'status' => 'active',
        ]);

        $listing = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => 1200.00,
            'stock_quantity' => 5,
            'condition' => 'new',
            'status' => ListingStatus::Active->value,
            'visibility' => ListingVisibility::Public,
        ]);

        return compact('admin', 'owner', 'customer', 'merchant', 'store', 'product', 'variant', 'listing');
    }

    public function test_hidden_listing_and_unverified_store_are_rejected_from_cart(): void
    {
        $fixture = $this->createMarketplaceFixture();
        $hiddenListing = Listing::create([
            'merchant_id' => $fixture['merchant']->id,
            'store_id' => $fixture['store']->id,
            'product_variant_id' => $fixture['variant']->id,
            'price' => 950.00,
            'stock_quantity' => 3,
            'condition' => 'new',
            'status' => ListingStatus::Active->value,
            'visibility' => ListingVisibility::Hidden,
        ]);

        Sanctum::actingAs($fixture['customer']);

        $this->postJson(route('api.v1.customer.cart.items.store'), [
            'listing_id' => $hiddenListing->public_id,
            'quantity' => 1,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('listing_id');

        $this->actingAsWeb($fixture['customer'])
            ->post(route('cart.items.store'), [
                'listing_id' => $hiddenListing->public_id,
                'quantity' => 1,
            ])->assertSessionHasErrors('listing_id');

        $fixture['store']->update([
            'verification_status' => StoreVerificationStatus::Draft,
        ]);

        $this->postJson(route('api.v1.customer.cart.items.store'), [
            'listing_id' => $fixture['listing']->public_id,
            'quantity' => 1,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('listing_id');
    }

    public function test_inline_new_address_rolls_back_when_checkout_fails_and_persists_when_valid(): void
    {
        $fixture = $this->createMarketplaceFixture();
        Sanctum::actingAs($fixture['customer']);

        $this->postJson(route('api.v1.customer.cart.items.store'), [
            'listing_id' => $fixture['listing']->public_id,
            'quantity' => 3,
        ])->assertCreated();

        // Simulate concurrent stock reduction before placeOrder executes.
        $fixture['listing']->update(['stock_quantity' => 1]);

        $newAddressPayload = [
            'title' => 'Home',
            'recipient_name' => 'Audit Customer',
            'phone' => '01099887766',
            'street_address' => '25 Tahrir Square',
            'latitude' => 30.0500,
            'longitude' => 31.2400,
        ];

        $this->postJson(route('api.v1.customer.checkout.store'), [
            'payment_method' => 'cash_on_delivery',
            'new_address' => $newAddressPayload,
        ])->assertStatus(422);

        $this->assertSame(0, CustomerAddress::query()->where('user_id', $fixture['customer']->id)->count());
        $this->assertSame(0, Order::query()->count());

        $cartResponse = $this->getJson(route('api.v1.customer.cart.show'))->assertOk();
        $itemId = $cartResponse->json('data.stores.0.items.0.id');

        $this->patchJson(route('api.v1.customer.cart.items.update', ['cartItem' => $itemId]), [
            'quantity' => 1,
        ])->assertOk();

        $this->postJson(route('api.v1.customer.checkout.store'), [
            'payment_method' => 'cash_on_delivery',
            'new_address' => $newAddressPayload,
        ])->assertCreated();

        $this->assertSame(1, CustomerAddress::query()->where('user_id', $fixture['customer']->id)->count());
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(0, $fixture['listing']->fresh()->stock_quantity);
    }

    public function test_fulfillment_type_and_status_progression_guards_on_suborders(): void
    {
        $fixture = $this->createMarketplaceFixture();
        Sanctum::actingAs($fixture['customer']);

        $this->postJson(route('api.v1.customer.cart.items.store'), [
            'listing_id' => $fixture['listing']->public_id,
            'quantity' => 1,
        ])->assertCreated();

        $orderRes = $this->postJson(route('api.v1.customer.checkout.store'), [
            'fulfillments' => [
                $fixture['store']->public_id => 'store_pickup',
            ],
            'payment_method' => 'cash_in_store',
        ])->assertCreated();

        $suborderPublicId = $orderRes->json('data.suborders.0.id');

        // Blocking out_for_delivery on a store_pickup suborder
        $this->actingAsWeb($fixture['owner'])
            ->post(route('merchant.orders.update_status', ['suborder' => $suborderPublicId]), [
                'status' => 'out_for_delivery',
            ])->assertSessionHasErrors('status');

        $this->actingAsWeb($fixture['owner'])
            ->post(route('merchant.orders.update_status', ['suborder' => $suborderPublicId]), [
                'status' => 'confirmed',
            ])->assertSessionHasNoErrors();

        $this->actingAsWeb($fixture['owner'])
            ->post(route('merchant.orders.update_status', ['suborder' => $suborderPublicId]), [
                'status' => 'ready_for_pickup',
            ])->assertSessionHasNoErrors();

        $suborder = Suborder::query()->where('public_id', $suborderPublicId)->firstOrFail();
        $this->assertSame('ready_for_pickup', $suborder->status);

        // Blocking backward status transition
        $this->actingAsWeb($fixture['owner'])
            ->post(route('merchant.orders.update_status', ['suborder' => $suborderPublicId]), [
                'status' => 'pending',
            ])->assertSessionHasErrors('status');
    }

    public function test_refund_dispute_admin_approval_restocks_reverses_ledger_and_syncs_order_payment_status(): void
    {
        Storage::fake('public');
        $fixture = $this->createMarketplaceFixture();
        Sanctum::actingAs($fixture['customer']);

        $this->postJson(route('api.v1.customer.cart.items.store'), [
            'listing_id' => $fixture['listing']->public_id,
            'quantity' => 2,
        ])->assertCreated();

        $orderRes = $this->postJson(route('api.v1.customer.checkout.store'), [
            'payment_method' => 'cash_on_delivery',
            'new_address' => [
                'title' => 'Home',
                'recipient_name' => 'Audit Customer',
                'phone' => '01099887766',
                'street_address' => '10 Opera St',
                'latitude' => 30.0500,
                'longitude' => 31.2400,
            ],
        ])->assertCreated();

        $orderId = $orderRes->json('data.id');
        $suborderId = $orderRes->json('data.suborders.0.id');

        $this->actingAsWeb($fixture['owner'])
            ->post(route('merchant.orders.update_status', ['suborder' => $suborderId]), [
                'status' => 'out_for_delivery',
            ])->assertSessionHasNoErrors();

        $otp = Suborder::query()->where('public_id', $suborderId)->firstOrFail()->delivery_otp;

        $this->actingAsWeb($fixture['owner'])
            ->post(route('merchant.orders.verify_delivery_otp', ['suborder' => $suborderId]), [
                'delivery_otp' => $otp,
            ])->assertSessionHasNoErrors();

        $order = Order::query()->where('public_id', $orderId)->firstOrFail();
        $this->assertSame('paid', $order->payment_status);

        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        // Customer files refund claim with enum reason + photo evidence via Mobile API
        Sanctum::actingAs($fixture['customer']);
        $evidenceFile = UploadedFile::fake()->createWithContent('broken-box.png', $tinyPng);

        $refundRes = $this->post(route('api.v1.customer.orders.suborders.refunds.store', [
            'order' => $orderId,
            'suborder' => $suborderId,
        ]), [
            'reason' => 'damaged_in_transit',
            'description' => 'Cracked shell on arrival',
            'evidence' => [$evidenceFile],
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->assertNotEmpty($refundRes->json('data.evidence_media'));

        // Duplicate open refund claim blocked
        $this->postJson(route('api.v1.customer.orders.suborders.refunds.store', [
            'order' => $orderId,
            'suborder' => $suborderId,
        ]), [
            'reason' => 'defective',
        ])->assertStatus(422);

        $detailRes = $this->getJson(route('api.v1.customer.orders.show', ['order' => $orderId]))->assertOk();
        $this->assertTrue((bool) $detailRes->json('data.suborders.0.has_open_refund'));
        $this->assertFalse((bool) $detailRes->json('data.suborders.0.can_request_return'));

        $refundRequest = RefundRequest::query()->firstOrFail();

        // Merchant contests claim with photo evidence
        $merchantEvidence = UploadedFile::fake()->createWithContent('packed-well.png', $tinyPng);
        $this->actingAsWeb($fixture['owner'])
            ->post(route('merchant.orders.respond_dispute', ['refundRequest' => $refundRequest]), [
                'response' => 'contested',
                'notes' => 'Packed securely before courier handoff',
                'merchant_evidence' => [$merchantEvidence],
            ])->assertRedirect()->assertSessionHasNoErrors();

        $suborder = Suborder::query()->where('public_id', $suborderId)->firstOrFail();
        $refundRequest->refresh();
        $this->assertSame('disputed', $suborder->status);
        $this->assertSame('under_review', $refundRequest->status);
        $this->assertNotEmpty($refundRequest->merchant_evidence_media);

        // Merchant disputed tab lists open disputed suborders
        $this->actingAsWeb($fixture['owner'])
            ->get(route('merchant.orders.index', ['status' => 'disputed']))
            ->assertOk()
            ->assertSee($suborder->suborder_number);

        // Admin approves refund with restock_items = true
        $this->actingAsWeb($fixture['admin'])
            ->post(route('admin.refunds.decide', ['refundRequest' => $refundRequest]), [
                'decision' => 'approved',
                'admin_notes' => 'Customer photo clearly shows transit crack',
                'restock_items' => '1',
            ])->assertRedirect()->assertSessionHas('success')->assertSessionHasNoErrors();

        $refundRequest->refresh();
        $suborder->refresh();
        $order->refresh();

        $this->assertSame('approved', $refundRequest->status);
        $this->assertSame('Customer photo clearly shows transit crack', $refundRequest->admin_notes);
        $this->assertSame('refunded', $suborder->status);
        $this->assertSame('refunded', $order->payment_status);
        $this->assertSame(5, $fixture['listing']->fresh()->stock_quantity);

        $this->assertTrue(
            InventoryMovement::query()
                ->where('listing_id', $fixture['listing']->id)
                ->where('change_type', 'return')
                ->where('quantity_delta', 2)
                ->exists()
        );

        $this->assertTrue(
            MerchantFinancialLedger::query()
                ->where('suborder_id', $suborder->id)
                ->where('entry_type', LedgerEntryType::CommissionReversal)
                ->where('net_merchant_amount', '<', 0)
                ->exists()
        );
    }

    public function test_admin_reject_dispute_restores_delivered_and_admin_can_view_and_cancel_suborder(): void
    {
        $fixture = $this->createMarketplaceFixture();
        Sanctum::actingAs($fixture['customer']);

        $this->postJson(route('api.v1.customer.cart.items.store'), [
            'listing_id' => $fixture['listing']->public_id,
            'quantity' => 1,
        ])->assertCreated();

        $orderOneRes = $this->postJson(route('api.v1.customer.checkout.store'), [
            'payment_method' => 'cash_on_delivery',
            'new_address' => [
                'title' => 'Home',
                'recipient_name' => 'Audit Customer',
                'phone' => '01099887766',
                'street_address' => '15 Zamalek',
                'latitude' => 30.0550,
                'longitude' => 31.2200,
            ],
        ])->assertCreated();

        $orderOneId = $orderOneRes->json('data.id');
        $suborderOneId = $orderOneRes->json('data.suborders.0.id');

        $this->actingAsWeb($fixture['owner'])
            ->post(route('merchant.orders.update_status', ['suborder' => $suborderOneId]), ['status' => 'out_for_delivery'])
            ->assertSessionHasNoErrors();
        $otp = Suborder::query()->where('public_id', $suborderOneId)->firstOrFail()->delivery_otp;
        $this->actingAsWeb($fixture['owner'])
            ->post(route('merchant.orders.verify_delivery_otp', ['suborder' => $suborderOneId]), ['delivery_otp' => $otp])
            ->assertSessionHasNoErrors();

        Sanctum::actingAs($fixture['customer']);
        $this->postJson(route('api.v1.customer.orders.suborders.refunds.store', [
            'order' => $orderOneId,
            'suborder' => $suborderOneId,
        ]), [
            'reason' => 'not_as_described',
        ])->assertCreated();

        $refundRequest = RefundRequest::query()->firstOrFail();

        $this->actingAsWeb($fixture['owner'])
            ->post(route('merchant.orders.respond_dispute', ['refundRequest' => $refundRequest]), [
                'response' => 'contested',
                'notes' => 'Matches product specification',
            ])->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAsWeb($fixture['admin'])
            ->post(route('admin.refunds.decide', ['refundRequest' => $refundRequest]), [
                'decision' => 'rejected',
                'admin_notes' => 'Specs match listing',
            ])->assertRedirect()->assertSessionHas('success')->assertSessionHasNoErrors();

        $suborderOne = Suborder::query()->where('public_id', $suborderOneId)->firstOrFail();
        $orderOne = Order::query()->where('public_id', $orderOneId)->firstOrFail();
        $this->assertSame('delivered', $suborderOne->status);
        $this->assertSame('rejected', $refundRequest->fresh()->status);
        $this->assertSame(OrderStatus::Completed, $orderOne->status);

        // Second pending order viewed and cancelled by Admin
        Sanctum::actingAs($fixture['customer']);
        $this->postJson(route('api.v1.customer.cart.items.store'), [
            'listing_id' => $fixture['listing']->public_id,
            'quantity' => 1,
        ])->assertCreated();

        $orderTwoRes = $this->postJson(route('api.v1.customer.checkout.store'), [
            'fulfillments' => [
                $fixture['store']->public_id => 'store_pickup',
            ],
            'payment_method' => 'cash_in_store',
        ])->assertCreated();

        $orderTwo = Order::query()->where('public_id', $orderTwoRes->json('data.id'))->firstOrFail();
        $suborderTwo = $orderTwo->suborders()->firstOrFail();

        $this->actingAsWeb($fixture['admin'])
            ->get(route('admin.orders.show', ['order' => $orderTwo]))
            ->assertOk()
            ->assertSee($suborderTwo->suborder_number);

        $this->actingAsWeb($fixture['admin'])
            ->post(route('admin.orders.suborders.cancel', [
                'order' => $orderTwo,
                'suborder' => $suborderTwo,
            ]), [
                'notes' => 'Admin manual cancellation for verification',
            ])->assertSessionHasNoErrors();

        $this->assertSame('cancelled', $suborderTwo->fresh()->status);
        $this->assertSame(4, $fixture['listing']->fresh()->stock_quantity);
    }

    public function test_mobile_api_product_variant_colors_and_order_item_metadata(): void
    {
        $fixture = $this->createMarketplaceFixture();
        ListingMedia::create([
            'listing_id' => $fixture['listing']->id,
            'object_key' => 'products/sample-earphones.webp',
            'variants' => ['thumbnail' => 'products/sample-earphones-thumb.webp'],
            'sort_order' => 1,
        ]);

        $productRes = $this->getJson(route('api.v1.products.show', ['slug' => $fixture['product']->slug]))
            ->assertOk();

        $this->assertSame('أسود ليلي', $productRes->json('data.variants.0.color_name_ar'));
        $this->assertSame('Midnight Black', $productRes->json('data.variants.0.color_name_en'));
        $this->assertSame('#111827', $productRes->json('data.variants.0.color_hex'));

        Sanctum::actingAs($fixture['customer']);
        $this->postJson(route('api.v1.customer.cart.items.store'), [
            'listing_id' => $fixture['listing']->public_id,
            'quantity' => 1,
            'selected_color' => [
                'name' => 'Midnight Black',
                'hex' => '#111827',
            ],
        ])->assertCreated();

        $placeRes = $this->postJson(route('api.v1.customer.checkout.store'), [
            'fulfillments' => [
                $fixture['store']->public_id => 'store_pickup',
            ],
            'payment_method' => 'cash_in_store',
        ])->assertCreated();

        $orderId = $placeRes->json('data.id');
        $orderRes = $this->getJson(route('api.v1.customer.orders.show', ['order' => $orderId]))
            ->assertOk();

        $this->assertSame('Midnight Black', $orderRes->json('data.suborders.0.items.0.selected_color.name'));
        $this->assertNotEmpty($orderRes->json('data.suborders.0.items.0.image_url'));
        $this->assertArrayHasKey('has_open_refund', $orderRes->json('data.suborders.0'));
        $this->assertArrayHasKey('remaining_refundable_amount', $orderRes->json('data.suborders.0'));
    }
}
