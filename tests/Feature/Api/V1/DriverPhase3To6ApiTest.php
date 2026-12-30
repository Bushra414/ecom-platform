<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Modules\Delivery\Enums\DriverAccountStatus;
use App\Modules\Delivery\Enums\DriverVerificationStatus;
use App\Modules\Delivery\Enums\FuelType;
use App\Modules\Delivery\Enums\VehicleVerificationStatus;
use App\Modules\Delivery\Models\DeliveryAssignment;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Delivery\Models\DriverVehicle;
use App\Modules\Delivery\Models\VehicleType;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentMethod;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\OrderFulfillmentService;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreLocation;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DriverPhase3To6ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
    }

    private function seedAcceptedAssignment(): array
    {
        $vt = VehicleType::create([
            'name_ar' => 'موتوسيكل',
            'name_en' => 'Motorcycle',
            'fuel_type' => FuelType::Petrol,
            'max_weight_kg' => 25,
            'base_compensation' => 35,
            'is_active' => true,
        ]);

        $driverUser = User::factory()->create(['phone' => '+201077778888']);
        $driverUser->assignRole('driver');
        $driver = Driver::create([
            'user_id' => $driverUser->id,
            'name_ar' => 'طارق السائق',
            'name_en' => 'Tarek Driver',
            'national_id' => '29907071234567',
            'phone' => '+201077778888',
            'license_number' => 'LIC-7788',
            'verification_status' => DriverVerificationStatus::Verified,
            'account_status' => DriverAccountStatus::Active,
            'availability_status' => 'online',
            'current_lat' => 30.045,
            'current_lng' => 31.236,
            'last_location_at' => now(),
        ]);
        $vehicle = DriverVehicle::create([
            'driver_id' => $driver->id,
            'vehicle_type_id' => $vt->id,
            'plate_number' => 'د هـ و 555',
            'make' => 'Bajaj',
            'model' => 'Boxer',
            'verification_status' => VehicleVerificationStatus::Verified,
        ]);
        $driver->update(['active_vehicle_id' => $vehicle->id]);

        $merchantUser = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($merchantUser, new CreateMerchantData(
            displayName: 'Cairo Gadgets',
            legalName: 'Cairo Gadgets LLC',
            businessType: BusinessType::Retail,
        ));
        $merchant->update(['status' => 'active']);
        $market = Market::query()->firstOrFail();
        $store = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'name_ar' => 'فرع وسط البلد',
            'name_en' => 'Downtown Branch',
            'slug' => 'downtown-'.uniqid(),
            'status' => StoreStatus::Active,
            'visibility' => StoreVisibility::Public,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);
        StoreLocation::create([
            'store_id' => $store->id,
            'address_text' => '22 Abdel Aziz St, Cairo',
            'latitude' => 30.0444,
            'longitude' => 31.2357,
        ]);

        $customer = User::factory()->create(['first_name' => 'Heba', 'last_name' => 'Adel']);
        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::Confirmed,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'subtotal' => 900,
            'shipping_fee' => 30,
            'total_amount' => 930,
            'shipping_address' => '10 Zamalek, Cairo',
            'delivery_lat' => 30.0609,
            'delivery_lng' => 31.2197,
        ]);
        $suborder = Suborder::create([
            'order_id' => $order->id,
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'status' => 'in_preparation',
            'fulfillment_type' => 'courier_delivery',
            'subtotal' => 900,
            'shipping_fee' => 30,
            'total_amount' => 930,
            'estimated_weight_kg' => 2.5,
        ]);

        app(OrderFulfillmentService::class)->transitionStatus(
            suborder: $suborder,
            newStatus: 'handed_to_courier',
            actor: $merchantUser,
            actorType: 'merchant',
        );

        $assignment = DeliveryAssignment::where('suborder_id', $suborder->id)
            ->where('driver_id', $driver->id)
            ->firstOrFail();

        Sanctum::actingAs($driverUser);
        $this->postJson("/api/v1/driver/assignments/{$assignment->public_id}/accept")->assertOk();

        return [$driverUser, $driver, $assignment->fresh(), $suborder->fresh(), $vt];
    }

    public function test_full_delivery_lifecycle_otp_earnings_reconciliation_and_notifications(): void
    {
        [$driverUser, $driver, $assignment, $suborder, $vt] = $this->seedAcceptedAssignment();
        Sanctum::actingAs($driverUser);

        $this->getJson('/api/v1/driver/deliveries/active')
            ->assertOk()
            ->assertJsonPath('data.id', $assignment->public_id);

        $this->postJson("/api/v1/driver/deliveries/{$assignment->public_id}/arrive-pickup")
            ->assertOk()
            ->assertJsonPath('data.status', 'arrived_pickup');

        $stop = $assignment->stops()->firstOrFail();
        $pickupCode = $stop->revealPickupCode();
        $this->assertNotNull($pickupCode);

        $this->postJson("/api/v1/driver/deliveries/{$assignment->public_id}/confirm-collection", [
            'pickup_code' => '000000',
            'notes' => 'Wrong code',
        ])->assertUnprocessable();

        $this->postJson("/api/v1/driver/deliveries/{$assignment->public_id}/confirm-collection", [
            'pickup_code' => $pickupCode,
            'notes' => 'Parcel sealed',
        ])->assertOk()->assertJsonPath('data.status', 'collected');

        // Stop pickup code is cleared after verification
        $this->assertNull($stop->fresh()->revealPickupCode());

        $this->postJson("/api/v1/driver/deliveries/{$assignment->public_id}/start")
            ->assertOk()
            ->assertJsonPath('data.status', 'in_transit')
            ->assertJsonPath('data.suborder.status', 'out_for_delivery');

        $this->postJson("/api/v1/driver/deliveries/{$assignment->public_id}/arrive-destination")
            ->assertOk()
            ->assertJsonPath('data.status', 'arrived_destination');

        // Wrong OTP rejected
        $this->postJson("/api/v1/driver/deliveries/{$assignment->public_id}/verify-handover", [
            'delivery_otp' => '000000',
        ])->assertUnprocessable();

        // Real parent Order OTP completes delivery & creates DeliveryTransaction
        $otp = $suborder->fresh()->order->revealCustomerHandoverOtp();
        $this->assertNotNull($otp);
        $this->postJson("/api/v1/driver/deliveries/{$assignment->public_id}/verify-handover", [
            'delivery_otp' => $otp,
        ])->assertOk()
            ->assertJsonPath('data.status', 'delivered')
            ->assertJsonPath('data.suborder.status', 'delivered');

        // Parent Order OTP is hidden immediately after verification
        $this->assertNull($suborder->fresh()->order->revealCustomerHandoverOtp());

        // Duplicate handover rejected
        $this->postJson("/api/v1/driver/deliveries/{$assignment->public_id}/verify-handover", [
            'delivery_otp' => $otp,
        ])->assertUnprocessable();

        // History & Earnings
        $this->getJson('/api/v1/driver/deliveries?status=completed')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $earnings = $this->getJson('/api/v1/driver/earnings')
            ->assertOk()
            ->assertJsonPath('data.completed_deliveries', 1);
        $this->assertEquals(930.0, (float) $earnings->json('data.outstanding_cash_held'));

        // Submit cash handoff -> returns HND-* confirmation code & blocks duplicate pending handoff
        $recon = $this->postJson('/api/v1/driver/reconciliation', ['notes' => 'Evening shift'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'submitted');
        $this->assertStringStartsWith('HND-', (string) $recon->json('data.handoff_code'));

        $this->postJson('/api/v1/driver/reconciliation')->assertUnprocessable();

        $this->getJson('/api/v1/driver/reconciliation')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Admin verifies handoff code & reconciles -> cash_handed_over updates, outstanding_cash_held resets to 0
        $handoffCode = (string) $recon->json('data.handoff_code');
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin)
            ->get(route('admin.drivers.show', $driver))
            ->assertOk()
            ->assertSee($handoffCode);

        $this->actingAs($admin)
            ->post(route('admin.drivers.reconcile', $driver), [
                'period_start' => now()->subDays(1)->toDateString(),
                'period_end' => now()->addDay()->toDateString(),
                'handoff_code' => $handoffCode,
                'notes' => 'Verified at cashier',
            ])
            ->assertRedirect();

        $this->actingAs($driverUser, 'sanctum');
        $afterRecon = $this->getJson('/api/v1/driver/earnings')->assertOk();
        $this->assertEquals(0.0, (float) $afterRecon->json('data.outstanding_cash_held'));
        $this->assertNull($afterRecon->json('data.active_handoff_submission'));
        $this->assertEquals('completed', $this->getJson('/api/v1/driver/reconciliation')->json('data.0.status'));

        // Notifications & FCM device registration
        $notifs = $this->getJson('/api/v1/driver/notifications')->assertOk();
        $this->assertGreaterThanOrEqual(1, count($notifs->json('data')));
        $this->postJson('/api/v1/driver/notifications/read-all')->assertOk();

        $device = $this->postJson('/api/v1/driver/devices', [
            'token' => 'fcm-driver-token-123456',
            'platform' => 'android',
        ])->assertStatus(201);
        $deviceId = $device->json('data.id');
        $this->deleteJson("/api/v1/driver/devices/{$deviceId}")->assertOk();

        // Another driver gets 403 on this assignment
        $otherUser = User::factory()->create(['phone' => '+201099990000']);
        $otherUser->assignRole('driver');
        Driver::create([
            'user_id' => $otherUser->id,
            'name_ar' => 'سائق آخر',
            'national_id' => '29909091234567',
            'phone' => '+201099990000',
            'license_number' => 'LIC-9090',
            'verification_status' => DriverVerificationStatus::Verified,
            'account_status' => DriverAccountStatus::Active,
        ]);
        Sanctum::actingAs($otherUser);
        $this->getJson("/api/v1/driver/deliveries/{$assignment->public_id}")->assertForbidden();
        $this->postJson("/api/v1/driver/deliveries/{$assignment->public_id}/arrive-pickup")->assertForbidden();
    }
}
