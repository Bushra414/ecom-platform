<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Modules\Delivery\Enums\DriverAccountStatus;
use App\Modules\Delivery\Enums\DriverVerificationStatus;
use App\Modules\Delivery\Enums\FuelType;
use App\Modules\Delivery\Enums\VehicleVerificationStatus;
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
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Http\Middleware\ThrottleRequests;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MerchantDriverHandoffTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolesAndPermissionsSeeder::class,
            GeographyAndMarketSeeder::class,
        ]);
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    public function test_active_handed_off_orders_appear_for_online_drivers_and_connect_back_to_merchant(): void
    {
        $merchantUser = User::factory()->create(['phone' => '+201001112233']);
        $merchantUser->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($merchantUser, new CreateMerchantData(
            displayName: 'Test Merchant',
            legalName: 'Test Merchant LLC',
            businessType: BusinessType::Retail,
        ));
        $merchant->update(['status' => 'active']);

        $market = Market::query()->firstOrFail();

        $store = Store::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'name_ar' => 'فرع العتبة',
            'name_en' => 'Attaba Store',
            'slug' => 'attaba-store-'.uniqid(),
            'status' => StoreStatus::Active,
            'visibility' => StoreVisibility::Public,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);

        $customer = User::factory()->create(['phone' => '+201009998877']);
        $customer->assignRole('customer');

        $order = Order::create([
            'public_id' => (string) Str::ulid(),
            'order_number' => 'ORD-HANDOFF-1',
            'customer_id' => $customer->id,
            'status' => OrderStatus::Confirmed,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'subtotal' => 200.00,
            'shipping_fee' => 20.00,
            'total_amount' => 220.00,
            'shipping_address' => 'Cairo, Egypt',
        ]);

        // Pre-existing active courier order handed off before driver comes online (and without store GPS)
        $suborder = Suborder::create([
            'public_id' => (string) Str::ulid(),
            'order_id' => $order->id,
            'store_id' => $store->id,
            'merchant_id' => $merchant->id,
            'suborder_number' => 'SUB-HANDOFF-1',
            'status' => 'handed_to_courier',
            'fulfillment_type' => 'courier_delivery',
            'subtotal' => 200.00,
            'shipping_fee' => 20.00,
            'total_amount' => 220.00,
            'estimated_weight_kg' => 3.0,
        ]);

        $driverUser = User::factory()->create(['phone' => '+201055566677']);
        $driverUser->assignRole('driver');

        $driver = Driver::create([
            'user_id' => $driverUser->id,
            'name_ar' => 'كابتن أحمد',
            'name_en' => 'Captain Ahmed',
            'national_id' => '29901011234569',
            'phone' => '+201055566677',
            'license_number' => 'LIC-HANDOFF',
            'verification_status' => DriverVerificationStatus::Verified,
            'account_status' => DriverAccountStatus::Active,
            'availability_status' => 'online',
        ]);

        $vt = VehicleType::create([
            'name_ar' => 'موتوسيكل',
            'name_en' => 'Motorcycle',
            'fuel_type' => FuelType::Petrol,
            'avg_consumption_per_100km' => 3.5,
            'fuel_price_reference' => 15.00,
            'maintenance_cost_per_km' => 0.40,
            'other_operating_cost_per_km' => 0.20,
            'max_weight_kg' => 25,
            'max_length_cm' => 40,
            'max_width_cm' => 40,
            'max_height_cm' => 40,
            'base_compensation' => 25.00,
            'is_active' => true,
        ]);

        $vehicle = DriverVehicle::create([
            'driver_id' => $driver->id,
            'vehicle_type_id' => $vt->id,
            'plate_number' => 'CAI-999',
            'make' => 'Honda',
            'model' => 'CB',
            'verification_status' => VehicleVerificationStatus::Verified,
        ]);
        $driver->update(['active_vehicle_id' => $vehicle->id]);

        // Online driver sees the active order even without GPS coordinates
        $assignmentsRes = $this->actingAs($driverUser, 'sanctum')
            ->getJson('/api/v1/driver/assignments')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.suborder.suborder_number', 'SUB-HANDOFF-1');

        $assignmentId = $assignmentsRes->json('data.0.id');

        // Driver accepts the handoff offer
        $this->actingAs($driverUser, 'sanctum')
            ->postJson("/api/v1/driver/assignments/{$assignmentId}/accept")
            ->assertOk()
            ->assertJsonPath('data.status', 'accepted');

        // Merchant sees the assigned driver, handoff status, and 6-digit pickup handoff code
        $merchantOrderRes = $this->actingAs($merchantUser, 'sanctum')
            ->getJson("/api/v1/merchant/orders/{$suborder->public_id}")
            ->assertOk()
            ->assertJsonPath('data.driver.name_ar', 'كابتن أحمد')
            ->assertJsonPath('data.driver.vehicle_plate', 'CAI-999')
            ->assertJsonPath('data.driver.assignment_status', 'accepted');

        $pickupCode = $merchantOrderRes->json('data.driver.pickup_handoff_code');
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $pickupCode);

        // Driver arrives at merchant and confirms collection using the merchant's handoff code
        $this->actingAs($driverUser, 'sanctum')
            ->postJson("/api/v1/driver/deliveries/{$assignmentId}/arrive-pickup")
            ->assertOk();

        $this->actingAs($driverUser, 'sanctum')
            ->postJson("/api/v1/driver/deliveries/{$assignmentId}/confirm-collection", [
                'pickup_code' => $pickupCode,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'collected');
    }
}
