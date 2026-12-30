<?php

namespace Tests\Feature\Orders;

use App\Models\LedgerTransaction;
use App\Models\User;
use App\Modules\Delivery\Enums\DriverAccountStatus;
use App\Modules\Delivery\Enums\DriverVerificationStatus;
use App\Modules\Delivery\Enums\VehicleVerificationStatus;
use App\Modules\Delivery\Models\DeliveryAssignment;
use App\Modules\Delivery\Models\DeliveryTransaction;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Delivery\Models\DriverVehicle;
use App\Modules\Delivery\Models\VehicleType;
use App\Modules\Delivery\Services\DriverDispatchService;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentMethod;
use App\Modules\Orders\Models\MerchantFinancialLedger;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\RefundRequest;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\OrderFulfillmentService;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreLocation;
use App\Services\Finance\LedgerService;
use Database\Seeders\DeliveryMatchingConfigSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\VehicleTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnifiedParentOrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $driverUser;

    private Driver $driver;

    private Order $order;

    /** @var array<int, Suborder> */
    private array $suborders = [];

    /** @var array<int, User> */
    private array $merchantUsers = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolesAndPermissionsSeeder::class,
            GeographyAndMarketSeeder::class,
            VehicleTypeSeeder::class,
            DeliveryMatchingConfigSeeder::class,
        ]);

        $this->customer = User::factory()->create();
        $this->customer->assignRole('customer');

        $this->driverUser = User::factory()->create(['phone' => '+201012345678']);
        $this->driverUser->assignRole('driver');

        $this->driver = Driver::create([
            'user_id' => $this->driverUser->id,
            'name_ar' => 'سائق موحد',
            'name_en' => 'Unified Driver',
            'national_id' => '29501019991111',
            'phone' => '+201012345678',
            'license_number' => 'LIC-UNI-1',
            'verification_status' => DriverVerificationStatus::Verified,
            'account_status' => DriverAccountStatus::Active,
            'availability_status' => 'online',
            'current_lat' => 30.0445,
            'current_lng' => 31.2358,
            'last_location_at' => now(),
        ]);

        $vt = VehicleType::query()->firstOrFail();
        $vehicle = DriverVehicle::create([
            'driver_id' => $this->driver->id,
            'vehicle_type_id' => $vt->id,
            'plate_number' => 'UNI-100',
            'make' => 'Bajaj',
            'model' => 'Boxer',
            'year' => 2024,
            'color' => 'Black',
            'verification_status' => VehicleVerificationStatus::Verified,
        ]);
        $this->driver->update(['active_vehicle_id' => $vehicle->id]);

        // Scenario A: 1 parent order, 3 merchants, 1 delivery fee (50 EGP)
        $this->order = Order::create([
            'customer_id' => $this->customer->id,
            'status' => OrderStatus::Pending,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'subtotal' => 900.00,
            'shipping_fee' => 50.00,
            'gross_delivery_cost' => 50.00,
            'customer_delivery_contribution' => 50.00,
            'total_amount' => 950.00,
            'shipping_address' => ['street_address' => 'Cairo, Egypt', 'latitude' => 30.055, 'longitude' => 31.245],
        ]);

        $market = Market::query()->firstOrFail();
        for ($i = 0; $i < 3; $i++) {
            $mUser = User::factory()->create();
            $mUser->assignRole('merchant');
            $merchant = app(CreateMerchant::class)->execute($mUser, new CreateMerchantData(
                displayName: "Merchant {$i}",
                businessType: BusinessType::Retail,
            ));
            $merchant->update(['status' => 'active']);
            $store = Store::create([
                'merchant_id' => $merchant->id,
                'market_id' => $market->id,
                'name_ar' => "متجر {$i}",
                'name_en' => "Store {$i}",
                'slug' => "store-{$i}-".uniqid(),
                'status' => StoreStatus::Active,
                'visibility' => StoreVisibility::Public,
                'verification_status' => StoreVerificationStatus::Verified,
            ]);
            $this->merchantUsers[] = $mUser;
            $this->suborders[] = Suborder::create([
                'order_id' => $this->order->id,
                'merchant_id' => $merchant->id,
                'store_id' => $store->id,
                'status' => 'pending',
                'fulfillment_type' => 'courier_delivery',
                'subtotal' => 300.00,
                'shipping_fee' => 0.00,
                'total_amount' => 300.00,
            ]);
        }
    }

    public function test_unified_parent_order_lifecycle_scenarios_a_through_f(): void
    {
        $fulfillment = app(OrderFulfillmentService::class);
        [$subA, $subB, $subC] = $this->suborders;
        [$uA, $uB, $uC] = $this->merchantUsers;

        // Scenario B: A & C become ready while B stays preparing -> parent stays processing, 0 driver offers
        $fulfillment->transitionStatus($subA, 'confirmed', $uA);
        $fulfillment->transitionStatus($subA, 'ready_for_pickup', $uA);
        $fulfillment->transitionStatus($subB, 'confirmed', $uB);
        $fulfillment->transitionStatus($subC, 'confirmed', $uC);
        $fulfillment->transitionStatus($subC, 'ready_for_pickup', $uC);

        $this->assertSame(OrderStatus::Processing, $this->order->fresh()->status);
        $this->assertSame(0, DeliveryAssignment::count());

        // When B becomes ready -> parent transitions to ReadyForPickup, 1 assignment with 3 stops created
        $fulfillment->transitionStatus($subB, 'ready_for_pickup', $uB);

        $this->order->refresh();
        $this->assertSame(OrderStatus::ReadyForPickup, $this->order->status);
        $this->assertTrue($this->order->hasDeliveryOtp());
        $this->assertSame(1, DeliveryAssignment::where('order_id', $this->order->id)->count());

        $assignment = DeliveryAssignment::with('stops')->firstOrFail();
        $this->assertCount(3, $assignment->stops);
        $this->assertSame('950.00', (string) $assignment->cash_to_collect);

        // Duplicate dispatch call (Scenario G idempotency) creates no duplicate assignment
        $accepted = app(DriverDispatchService::class)->acceptAssignment($this->driver, $assignment);
        app(DriverDispatchService::class)->dispatchParentOrder($this->order->fresh());
        $this->assertSame(1, DeliveryAssignment::where('order_id', $this->order->id)->count());

        $stops = $accepted->stops()->orderBy('stop_sequence')->get();
        $this->assertCount(3, $stops);

        // Scenario C: Partial pickup (2 of 3 stops) -> cannot start delivery yet
        $this->actingAs($this->driverUser, 'sanctum')
            ->postJson("/api/v1/driver/deliveries/{$accepted->public_id}/confirm-collection", [
                'stop_id' => $stops[0]->public_id,
                'pickup_code' => $stops[0]->revealPickupCode(),
            ])
            ->assertOk();

        $this->actingAs($this->driverUser, 'sanctum')
            ->postJson("/api/v1/driver/deliveries/{$accepted->public_id}/confirm-collection", [
                'stop_id' => $stops[1]->public_id,
                'pickup_code' => $stops[1]->revealPickupCode(),
            ])
            ->assertOk();

        $this->assertSame('arrived_pickup', $accepted->fresh()->status);
        $this->assertSame(OrderStatus::ReadyForPickup, $this->order->fresh()->status);

        $this->actingAs($this->driverUser, 'sanctum')
            ->postJson("/api/v1/driver/deliveries/{$accepted->public_id}/start")
            ->assertStatus(422);

        // Scenario D: Final stop collected -> start succeeds -> parent + all 3 suborders OutForDelivery
        $this->actingAs($this->driverUser, 'sanctum')
            ->postJson("/api/v1/driver/deliveries/{$accepted->public_id}/confirm-collection", [
                'stop_id' => $stops[2]->public_id,
                'pickup_code' => $stops[2]->revealPickupCode(),
            ])
            ->assertOk();

        $this->assertSame('collected', $accepted->fresh()->status);

        $this->actingAs($this->driverUser, 'sanctum')
            ->postJson("/api/v1/driver/deliveries/{$accepted->public_id}/start")
            ->assertOk();

        $this->assertSame(OrderStatus::OutForDelivery, $this->order->fresh()->status);
        foreach ($this->suborders as $sub) {
            $this->assertSame('out_for_delivery', $sub->fresh()->status);
        }

        // Scenario E: Single parent Delivery OTP completes all 3 suborders + parent order
        $parentOtp = $this->order->fresh()->revealCustomerHandoverOtp();
        $this->assertNotNull($parentOtp);

        $this->actingAs($this->driverUser, 'sanctum')
            ->postJson("/api/v1/driver/deliveries/{$accepted->public_id}/verify-handover", [
                'delivery_otp' => $parentOtp,
                'cash_collected' => true,
            ])
            ->assertOk();

        $this->assertSame(OrderStatus::Completed, $this->order->fresh()->status);
        foreach ($this->suborders as $sub) {
            $this->assertSame('delivered', $sub->fresh()->status);
        }

        // Scenario F: Financial integrity - 1 DeliveryTransaction (pickup_count=3), 3 independent merchant ledger rows, balanced trial balance
        $this->assertSame(1, DeliveryTransaction::where('order_id', $this->order->id)->count());
        $tx = DeliveryTransaction::where('order_id', $this->order->id)->firstOrFail();
        $this->assertSame(3, $tx->pickup_count);
        $this->assertSame(95000, $tx->expected_cod_piasters);
        $this->assertSame(3, MerchantFinancialLedger::count());
        $this->assertSame(2, LedgerTransaction::whereIn('event_type', ['cod_collected', 'driver_comp_earned'])->count());
        $this->assertTrue(app(LedgerService::class)->trialBalance()['is_balanced']);

        // Web customer order detail renders ONE unified tracking bar & single delivery fee
        auth()->forgetGuards();
        $this->actingAs($this->customer, 'web')
            ->get(route('customer.orders.show', $this->order))
            ->assertOk()
            ->assertSee('Unified Order Tracking')
            ->assertDontSee('Shipment Delivery Fee');
    }

    public function test_scenario_g_merchant_cancellation_unblocks_remaining_suborders(): void
    {
        $fulfillment = app(OrderFulfillmentService::class);
        [$subA, $subB, $subC] = $this->suborders;
        [$uA, $uB, $uC] = $this->merchantUsers;

        $fulfillment->transitionStatus($subA, 'ready_for_pickup', $uA);
        $fulfillment->transitionStatus($subC, 'ready_for_pickup', $uC);
        $this->assertSame(OrderStatus::Processing, $this->order->fresh()->status);
        $this->assertSame(0, DeliveryAssignment::count());

        // Scenario G: Merchant B cancels -> only A and C remain, so parent becomes ReadyForPickup with 2 stops
        // and cash_to_collect reflects ONLY active suborders + shipping (650.00, not 950.00)
        $fulfillment->transitionStatus($subB, 'cancelled', $uB);

        $this->assertSame(OrderStatus::ReadyForPickup, $this->order->fresh()->status);
        $assignment = DeliveryAssignment::with('stops')->firstOrFail();
        $this->assertCount(2, $assignment->stops);
        $this->assertSame('650.00', (string) $assignment->cash_to_collect);
    }

    public function test_driver_offer_payload_cod_fee_accounting_and_multi_merchant_refunds(): void
    {
        $fulfillment = app(OrderFulfillmentService::class);
        [$subA, $subB, $subC] = $this->suborders;
        [$uA, $uB, $uC] = $this->merchantUsers;

        $this->order->update([
            'total_amount' => 962.00,
            'delivery_pricing_snapshot_json' => ['cod_fee' => 12.00],
        ]);

        // Add store location address_text, pickup note, and real OrderItem name
        StoreLocation::create([
            'store_id' => $subA->store_id,
            'address_text' => '15 Abdel Aziz Street, Cairo',
            'latitude' => 30.0444,
            'longitude' => 31.2357,
        ]);
        $subA->update(['notes' => 'Ask for Ahmed at counter 3']);
        OrderItem::create([
            'order_id' => $this->order->id,
            'suborder_id' => $subA->id,
            'product_name_ar' => 'هاتف سامسونج',
            'product_name_en' => 'Samsung Phone',
            'unit_price' => 300.00,
            'quantity' => 1,
            'total_price' => 300.00,
        ]);

        // Ready A, B, C -> 1 parent assignment created
        $fulfillment->transitionStatus($subA, 'ready_for_pickup', $uA);
        $fulfillment->transitionStatus($subB, 'ready_for_pickup', $uB);
        $fulfillment->transitionStatus($subC, 'ready_for_pickup', $uC);

        // syncOpenOrdersForDriver must never create suborder-only assignments
        app(DriverDispatchService::class)->syncOpenOrdersForDriver($this->driver);
        $this->assertSame(0, DeliveryAssignment::whereNull('order_id')->count());
        $this->assertSame(1, DeliveryAssignment::where('order_id', $this->order->id)->count());

        // Driver offer endpoint returns all 3 stops with real address_text, item name, and notes BEFORE accept
        $offersRes = $this->actingAs($this->driverUser, 'sanctum')
            ->getJson('/api/v1/driver/assignments')
            ->assertOk()
            ->assertJsonPath('data.0.pickup_stops_count', 3)
            ->assertJsonPath('data.0.cash_to_collect', 962);

        $stopA = collect($offersRes->json('data.0.pickup_stops'))->firstWhere('suborder_id', $subA->public_id);
        $this->assertSame('15 Abdel Aziz Street, Cairo', $stopA['address']);
        $this->assertSame('Ask for Ahmed at counter 3', $stopA['notes']);
        $this->assertSame('Samsung Phone', $stopA['items'][0]['title']);

        // Complete full delivery
        $assignment = DeliveryAssignment::with('stops')->firstOrFail();
        $accepted = app(DriverDispatchService::class)->acceptAssignment($this->driver, $assignment);
        foreach ($accepted->stops as $stop) {
            $this->actingAs($this->driverUser, 'sanctum')
                ->postJson("/api/v1/driver/deliveries/{$accepted->public_id}/confirm-collection", [
                    'stop_id' => $stop->public_id,
                    'pickup_code' => $stop->revealPickupCode(),
                ])
                ->assertOk();
        }
        $this->actingAs($this->driverUser, 'sanctum')
            ->postJson("/api/v1/driver/deliveries/{$accepted->public_id}/start")
            ->assertOk();
        $this->actingAs($this->driverUser, 'sanctum')
            ->postJson("/api/v1/driver/deliveries/{$accepted->public_id}/verify-handover", [
                'delivery_otp' => $this->order->fresh()->revealCustomerHandoverOtp(),
                'cash_collected' => true,
            ])
            ->assertOk();

        // COD fee (12 EGP) + shipping_fee (50 EGP) = 62 EGP routed to delivery_revenue, NOT merchant_payable
        $codTx = LedgerTransaction::where('event_type', 'cod_collected')->firstOrFail();
        $deliveryCredit = $codTx->entries()->whereHas('account', fn ($q) => $q->where('code', LedgerService::ACC_DELIVERY_REVENUE))->firstOrFail();
        $this->assertSame(6200, (int) $deliveryCredit->amount_piasters);
        $this->assertTrue(app(LedgerService::class)->trialBalance()['is_balanced']);

        // Multi-merchant full refund on A + partial refund on B; C stays untouched
        $refundA = RefundRequest::create([
            'order_id' => $this->order->id,
            'suborder_id' => $subA->id,
            'customer_id' => $this->customer->id,
            'merchant_id' => $subA->merchant_id,
            'reason' => 'damaged',
            'amount' => 300.00,
            'status' => 'pending',
        ]);
        $refundB = RefundRequest::create([
            'order_id' => $this->order->id,
            'suborder_id' => $subB->id,
            'customer_id' => $this->customer->id,
            'merchant_id' => $subB->merchant_id,
            'reason' => 'partial_missing',
            'amount' => 100.00,
            'status' => 'pending',
        ]);

        $fulfillment->respondToDispute($refundA, 'accepted', actor: $uA);
        $fulfillment->respondToDispute($refundB, 'accepted', actor: $uB);

        $this->assertSame('refunded', $subA->fresh()->status);
        $this->assertSame('delivered', $subB->fresh()->status);
        $this->assertSame('delivered', $subC->fresh()->status);
        $this->assertSame(1, MerchantFinancialLedger::where('suborder_id', $subA->id)->where('refund_request_id', $refundA->id)->count());
        $this->assertSame(1, MerchantFinancialLedger::where('suborder_id', $subB->id)->where('refund_request_id', $refundB->id)->count());
        $this->assertSame(0, MerchantFinancialLedger::where('suborder_id', $subC->id)->whereNotNull('refund_request_id')->count());
    }
}
