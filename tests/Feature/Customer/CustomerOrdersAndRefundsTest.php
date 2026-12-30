<?php

namespace Tests\Feature\Customer;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\RefundRequest;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\OrderFulfillmentService;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Market;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerOrdersAndRefundsTest extends TestCase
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
     * @return array{customer: User, merchantOwner: User, order: Order, suborder: Suborder, listing: Listing}
     */
    private function createOrderFixture(string $status = 'pending', float $amount = 750.00): array
    {
        $merchantOwner = User::factory()->create();
        $merchantOwner->assignRole('merchant');

        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $merchant = app(CreateMerchant::class)->execute($merchantOwner, new CreateMerchantData(
            displayName: 'Cairo Gadgets',
            legalName: 'Cairo Gadgets Co',
            businessType: BusinessType::Retail
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $market = Market::query()->where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'متجر القاهرة',
            nameEn: 'Cairo Store',
            addressText: 'Tahrir Sq'
        ));
        $store->update(['verification_status' => StoreVerificationStatus::Verified]);

        $category = Category::query()->where('slug', 'mobile-phones')->firstOrFail();
        $product = Product::create([
            'name_ar' => 'باور بانك 20000',
            'name_en' => 'Power Bank 20000',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'PB-20K-'.random_int(100, 999),
            'status' => 'active',
        ]);
        $listing = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => $amount,
            'stock_quantity' => 4,
            'condition' => 'new',
            'status' => 'active',
        ]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'order_number' => 'ORD-CUST-'.random_int(1000, 9999),
            'status' => match ($status) {
                'delivered' => OrderStatus::Completed,
                'out_for_delivery' => OrderStatus::Processing,
                default => $status,
            },
            'payment_status' => $status === 'delivered' ? 'paid' : 'pending',
            'payment_method' => 'cash_on_delivery',
            'subtotal' => $amount,
            'shipping_fee' => 0,
            'total_amount' => $amount,
        ]);

        $suborder = Suborder::create([
            'order_id' => $order->id,
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'suborder_number' => 'SUB-CUST-'.random_int(1000, 9999),
            'status' => $status,
            'fulfillment_type' => 'courier_delivery',
            'subtotal' => $amount,
            'shipping_fee' => 0,
            'total_amount' => $amount,
            'delivery_otp' => $status === 'out_for_delivery' ? '654321' : null,
            'delivery_otp_verified_at' => $status === 'delivered' ? now()->subDays(2) : null,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'suborder_id' => $suborder->id,
            'listing_id' => $listing->id,
            'product_variant_id' => $variant->id,
            'product_name_ar' => $product->name_ar,
            'product_name_en' => $product->name_en,
            'unit_price' => $amount,
            'quantity' => 2,
            'total_price' => $amount * 2,
        ]);

        return compact('customer', 'merchantOwner', 'order', 'suborder', 'listing');
    }

    public function test_dashboard_and_order_tracking_render_real_data_without_hardcoded_wallet(): void
    {
        ['customer' => $customer, 'order' => $order, 'suborder' => $suborder] = $this->createOrderFixture('out_for_delivery');

        $this->actingAs($customer)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertDontSee('250.00');

        $this->actingAs($customer)
            ->get(route('customer.orders.index', ['status' => 'active']))
            ->assertOk()
            ->assertSee($order->order_number);

        $order->generateDeliveryOtp();
        $order->update(['status' => 'out_for_delivery']);
        $expectedOtp = $order->fresh()->revealCustomerHandoverOtp();
        $this->assertNotNull($expectedOtp);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order->public_id))
            ->assertOk()
            ->assertSee($suborder->suborder_number)
            ->assertSee($expectedOtp);
    }

    public function test_customer_can_cancel_pending_suborder_and_restore_inventory(): void
    {
        ['customer' => $customer, 'order' => $order, 'suborder' => $suborder, 'listing' => $listing] = $this->createOrderFixture('pending');

        $this->actingAs($customer)
            ->post(route('customer.orders.suborders.cancel', [$order->public_id, $suborder->public_id]), [
                'reason' => 'Ordered wrong capacity',
            ])
            ->assertRedirect();

        $this->assertSame('cancelled', $suborder->fresh()->status);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(6, $listing->fresh()->stock_quantity);
        $this->assertDatabaseHas('inventory_movements', [
            'listing_id' => $listing->id,
            'change_type' => 'release',
            'quantity_delta' => 2,
        ]);
    }

    public function test_customer_cannot_cancel_confirmed_or_shipped_suborder(): void
    {
        ['customer' => $customer, 'merchantOwner' => $merchantOwner, 'order' => $order, 'suborder' => $suborder, 'listing' => $listing] = $this->createOrderFixture('pending');

        app(OrderFulfillmentService::class)->transitionStatus($suborder, 'confirmed', $merchantOwner, 'Confirmed by store');

        $this->actingAs($customer)
            ->post(route('customer.orders.suborders.cancel', [$order->public_id, $suborder->public_id]), [
                'reason' => 'Try late cancel',
            ])
            ->assertSessionHasErrors('suborder');

        $this->assertSame('confirmed', $suborder->fresh()->status);
        $this->assertSame(4, $listing->fresh()->stock_quantity);
    }

    public function test_customer_can_submit_14_day_return_with_evidence_and_blocks_duplicate_or_expired(): void
    {
        Storage::fake('public');

        ['customer' => $customer, 'order' => $order, 'suborder' => $suborder] = $this->createOrderFixture('delivered', 750.00);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $file = UploadedFile::fake()->createWithContent('defect.png', $pngBytes);

        $this->actingAs($customer)
            ->post(route('customer.orders.suborders.refunds.store', [$order->public_id, $suborder->public_id]), [
                'reason' => 'defective',
                'description' => 'Unit will not charge.',
                'amount' => 750.00,
                'evidence' => [$file],
            ])
            ->assertRedirect();

        $refund = RefundRequest::query()->where('suborder_id', $suborder->id)->firstOrFail();
        $this->assertSame('pending', $refund->status);
        $this->assertCount(1, $refund->evidence_media);
        Storage::disk('local')->assertExists($refund->evidence_media[0]);

        // Duplicate open refund claim blocked
        $this->actingAs($customer)
            ->post(route('customer.orders.suborders.refunds.store', [$order->public_id, $suborder->public_id]), [
                'reason' => 'defective',
            ])
            ->assertSessionHasErrors('suborder');

        // Expired 14-day return window blocked
        $refund->update(['status' => 'rejected']);
        $suborder->update(['delivery_otp_verified_at' => now()->subDays(20)]);

        $this->actingAs($customer)
            ->post(route('customer.orders.suborders.refunds.store', [$order->public_id, $suborder->public_id]), [
                'reason' => 'other',
            ])
            ->assertSessionHasErrors('suborder');
    }

    public function test_customer_order_views_prominently_indicate_refund_status(): void
    {
        ['customer' => $customer, 'order' => $order, 'suborder' => $suborder] = $this->createOrderFixture('delivered', 750.00);

        $refund = RefundRequest::create([
            'order_id' => $order->id,
            'suborder_id' => $suborder->id,
            'customer_id' => $customer->id,
            'merchant_id' => $suborder->merchant_id,
            'reason' => 'defective',
            'description' => 'Adapter stopped working.',
            'amount' => $suborder->total_amount,
            'status' => 'approved',
        ]);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order->public_id))
            ->assertOk()
            ->assertSee('Refund Approved')
            ->assertSee('Approved Refund')
            ->assertSee('Net Paid After Refund')
            ->assertSee('Defective product');

        $this->actingAs($customer)
            ->get(route('customer.orders.index'))
            ->assertOk()
            ->assertSee('Refund Approved');

        $this->actingAs($customer)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('Refund Approved');

        $refund->update(['status' => 'under_review']);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order->public_id))
            ->assertOk()
            ->assertSee('Under Admin Review')
            ->assertSee('Pending Return Claim');

        $refund->update(['status' => 'rejected']);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order->public_id))
            ->assertOk()
            ->assertSee('Return Rejected')
            ->assertSee('Return Claim Rejected');
    }
}
