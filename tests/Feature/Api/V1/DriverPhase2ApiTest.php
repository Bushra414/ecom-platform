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
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DriverPhase2ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
    }

    private function createVerifiedDriver(string $phone, string $nationalId, VehicleType $vt, float $lat = 30.045, float $lng = 31.236): array
    {
        $user = User::factory()->create(['phone' => $phone]);
        $user->assignRole('driver');

        $driver = Driver::create([
            'user_id' => $user->id,
            'name_ar' => 'سائق '.$nationalId,
            'name_en' => 'Driver '.$nationalId,
            'national_id' => $nationalId,
            'phone' => $phone,
            'license_number' => 'LIC-'.$nationalId,
            'verification_status' => DriverVerificationStatus::Verified,
            'account_status' => DriverAccountStatus::Active,
            'availability_status' => 'online',
            'current_lat' => $lat,
            'current_lng' => $lng,
            'last_location_at' => now(),
        ]);

        $vehicle = DriverVehicle::create([
            'driver_id' => $driver->id,
            'vehicle_type_id' => $vt->id,
            'plate_number' => 'ABC-'.$nationalId,
            'make' => 'Bajaj',
            'model' => 'Boxer',
            'verification_status' => VehicleVerificationStatus::Verified,
        ]);

        $driver->update(['active_vehicle_id' => $vehicle->id]);

        return [$user, $driver, $vehicle];
    }

    public function test_driver_availability_and_gps_validation(): void
    {
        $vt = VehicleType::create([
            'name_ar' => 'موتوسيكل',
            'name_en' => 'Motorcycle',
            'fuel_type' => FuelType::Petrol,
            'max_weight_kg' => 25,
            'base_compensation' => 25,
            'is_active' => true,
        ]);

        // Unverified driver cannot go online
        $pendingUser = User::factory()->create(['phone' => '+201011111111']);
        $pendingUser->assignRole('driver');
        Driver::create([
            'user_id' => $pendingUser->id,
            'name_ar' => 'سائق جديد',
            'national_id' => '29901011111111',
            'phone' => '+201011111111',
            'license_number' => 'LIC-1',
            'verification_status' => DriverVerificationStatus::Pending,
            'account_status' => DriverAccountStatus::Active,
            'availability_status' => 'offline',
        ]);
        Sanctum::actingAs($pendingUser);

        $this->postJson('/api/v1/driver/availability', ['availability_status' => 'online'])
            ->assertUnprocessable();

        // Verified driver with verified vehicle can go online & update GPS
        [$verifiedUser] = $this->createVerifiedDriver('+201022222222', '29901012222222', $vt);
        Sanctum::actingAs($verifiedUser);

        $this->postJson('/api/v1/driver/availability', ['availability_status' => 'online'])
            ->assertOk()
            ->assertJsonPath('data.availability_status', 'online');

        // Stale GPS timestamp rejected
        $this->postJson('/api/v1/driver/location', [
            'lat' => 30.0444,
            'lng' => 31.2357,
            'recorded_at' => now()->subMinutes(10)->toIso8601String(),
        ])->assertUnprocessable();

        // Fresh GPS accepted
        $this->postJson('/api/v1/driver/location', [
            'lat' => 30.0444,
            'lng' => 31.2357,
            'accuracy_m' => 12.5,
            'recorded_at' => now()->toIso8601String(),
        ])->assertOk();
    }

    public function test_ready_suborder_dispatches_to_online_drivers_and_prevents_double_accept(): void
    {
        $vt = VehicleType::create([
            'name_ar' => 'موتوسيكل',
            'name_en' => 'Motorcycle',
            'fuel_type' => FuelType::Petrol,
            'max_weight_kg' => 25,
            'base_compensation' => 30,
            'is_active' => true,
        ]);

        [$user1, $driver1] = $this->createVerifiedDriver('+201033333333', '29901013333333', $vt, 30.045, 31.236);
        [$user2, $driver2] = $this->createVerifiedDriver('+201044444444', '29901014444444', $vt, 30.046, 31.237);

        $merchantUser = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($merchantUser, new CreateMerchantData(
            displayName: 'Cairo Tech',
            legalName: 'Cairo Tech LLC',
            businessType: BusinessType::Retail,
        ));
        $merchant->update(['status' => 'active']);

        $market = Market::query()->firstOrFail();
        $store = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'name_ar' => 'فرع التحرير',
            'name_en' => 'Tahrir Branch',
            'slug' => 'tahrir-'.uniqid(),
            'status' => StoreStatus::Active,
            'visibility' => StoreVisibility::Public,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);
        StoreLocation::create([
            'store_id' => $store->id,
            'address_text' => '15 Tahrir Sq, Cairo',
            'latitude' => 30.0444,
            'longitude' => 31.2357,
        ]);

        $customer = User::factory()->create(['first_name' => 'Sara', 'last_name' => 'Nabil']);
        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::Confirmed,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'subtotal' => 900,
            'shipping_fee' => 30,
            'total_amount' => 930,
            'shipping_address' => '20 Zamalek, Cairo',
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
            'estimated_weight_kg' => 3.5,
        ]);

        // Merchant marks handed_to_courier -> triggers Uber-style dispatch!
        app(OrderFulfillmentService::class)->transitionStatus(
            suborder: $suborder,
            newStatus: 'handed_to_courier',
            actor: $merchantUser,
            actorType: 'merchant',
        );

        $offer1 = DeliveryAssignment::where('suborder_id', $suborder->id)
            ->where('driver_id', $driver1->id)
            ->first();
        $offer2 = DeliveryAssignment::where('suborder_id', $suborder->id)
            ->where('driver_id', $driver2->id)
            ->first();

        $this->assertNotNull($offer1);
        $this->assertNotNull($offer2);
        $this->assertGreaterThan(0, (float) $offer1->estimated_compensation);

        // Driver 1 sees offer & accepts
        Sanctum::actingAs($user1);
        $this->getJson('/api/v1/driver/assignments')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->postJson("/api/v1/driver/assignments/{$offer1->public_id}/accept")
            ->assertOk()
            ->assertJsonPath('data.status', 'accepted');

        // Driver 2 cannot accept the same delivery -> 409 Conflict
        Sanctum::actingAs($user2);
        $this->postJson("/api/v1/driver/assignments/{$offer2->public_id}/accept")
            ->assertStatus(409);

        // Driver 2 cannot view Driver 1's assignment -> 403
        $this->getJson("/api/v1/driver/assignments/{$offer1->public_id}")
            ->assertForbidden();

        // Driver 1 dashboard reflects active assignment
        Sanctum::actingAs($user1);
        $this->getJson('/api/v1/driver/dashboard')
            ->assertOk()
            ->assertJsonPath('data.active_assignment.id', $offer1->public_id);
    }
}
