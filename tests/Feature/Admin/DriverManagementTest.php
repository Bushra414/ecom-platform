<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Delivery\Enums\DriverAccountStatus;
use App\Modules\Delivery\Enums\DriverVerificationStatus;
use App\Modules\Delivery\Enums\FuelType;
use App\Modules\Delivery\Enums\VehicleVerificationStatus;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Delivery\Models\DriverVehicle;
use App\Modules\Delivery\Models\VehicleType;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private VehicleType $vehicleType;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('super_admin');

        $this->vehicleType = VehicleType::create([
            'name_ar' => 'دراجة نارية',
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
            'base_compensation' => 20.00,
            'is_active' => true,
        ]);
    }

    public function test_guest_cannot_access_driver_routes(): void
    {
        $this->get(route('admin.drivers.index'))->assertStatus(404);
        $this->get(route('admin.drivers.create'))->assertStatus(404);
    }

    public function test_admin_can_view_drivers_index_with_search_and_filters(): void
    {
        Driver::create([
            'name_ar' => 'أحمد محمود',
            'national_id' => '29501011234567',
            'phone' => '01012345678',
            'license_number' => 'DL-98765',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.drivers.index', ['search' => 'أحمد']));
        $response->assertOk();
        $response->assertSee('أحمد محمود');
        $response->assertSee('01012345678');
    }

    public function test_admin_can_render_create_driver_page(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.drivers.create'));
        $response->assertOk();
        $response->assertSee('national_id');
    }

    public function test_admin_can_store_new_driver_with_optional_vehicle(): void
    {
        $payload = [
            'name_ar' => 'محمود مصطفى',
            'name_en' => 'Mahmoud Mostafa',
            'national_id' => '29901011234568',
            'phone' => '01234567890',
            'email' => 'mahmoud@delivery.com',
            'license_number' => 'DL-112233',
            'license_expiry' => '2028-12-31',
            'has_vehicle' => 1,
            'vehicle_type_id' => $this->vehicleType->id,
            'plate_number' => 'ق س د ٩٨٧٦',
            'make' => 'Bajaj',
            'model' => 'Pulsar 180',
            'year' => 2024,
            'color' => 'Black',
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.drivers.store'), $payload);
        $response->assertRedirect();

        $driver = Driver::where('national_id', '29901011234568')->first();
        $this->assertNotNull($driver);
        $this->assertEquals('محمود مصطفى', $driver->name_ar);
        $this->assertEquals(DriverVerificationStatus::Pending, $driver->verification_status);
        $this->assertCount(1, $driver->vehicles);

        $vehicle = $driver->vehicles->first();
        $this->assertEquals('ق س د ٩٨٧٦', $vehicle->plate_number);
        $this->assertEquals(VehicleVerificationStatus::Pending, $vehicle->verification_status);
    }

    public function test_admin_can_view_driver_details(): void
    {
        $driver = Driver::create([
            'name_ar' => 'كريم سالم',
            'national_id' => '29001011234569',
            'phone' => '01112223334',
            'license_number' => 'DL-445566',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.drivers.show', $driver));
        $response->assertOk();
        $response->assertSee($driver->phone);
    }

    public function test_admin_can_update_driver_details(): void
    {
        $driver = Driver::create([
            'name_ar' => 'سعيد حسني',
            'national_id' => '29101011234560',
            'phone' => '01512345678',
            'license_number' => 'DL-778899',
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.drivers.update', $driver), [
            'name_ar' => 'سعيد حسني المعدل',
            'national_id' => '29101011234560',
            'phone' => '01599998888',
            'license_number' => 'DL-778899-MOD',
        ]);

        $response->assertRedirect(route('admin.drivers.show', $driver));
        $driver->refresh();

        $this->assertEquals('سعيد حسني المعدل', $driver->name_ar);
        $this->assertEquals('01599998888', $driver->phone);
    }

    public function test_admin_can_verify_driver(): void
    {
        $driver = Driver::create([
            'name_ar' => 'طارق نبيل',
            'national_id' => '29201011234561',
            'phone' => '01099887766',
            'license_number' => 'DL-554433',
            'verification_status' => DriverVerificationStatus::Pending,
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.drivers.verify', $driver));
        $response->assertRedirect();

        $driver->refresh();
        $this->assertEquals(DriverVerificationStatus::Verified, $driver->verification_status);
        $this->assertNotNull($driver->verified_at);
        $this->assertEquals($this->admin->id, $driver->verified_by);
    }

    public function test_admin_can_reject_driver_with_reason(): void
    {
        $driver = Driver::create([
            'name_ar' => 'رامي عماد',
            'national_id' => '29301011234562',
            'phone' => '01299887766',
            'license_number' => 'DL-223344',
            'verification_status' => DriverVerificationStatus::Pending,
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.drivers.reject', $driver), [
            'rejection_reason' => 'صورة الرخصة غير واضحة.',
        ]);

        $response->assertRedirect();
        $driver->refresh();
        $this->assertEquals(DriverVerificationStatus::Rejected, $driver->verification_status);
        $this->assertEquals('صورة الرخصة غير واضحة.', $driver->rejection_reason);
    }

    public function test_admin_can_suspend_and_reactivate_driver(): void
    {
        $driver = Driver::create([
            'name_ar' => 'ياسر خالد',
            'national_id' => '29401011234563',
            'phone' => '01199887766',
            'license_number' => 'DL-998811',
            'account_status' => DriverAccountStatus::Active,
        ]);

        // Suspend
        $this->actingAs($this->admin)->post(route('admin.drivers.suspend', $driver), [
            'admin_notes' => 'مخالفة معايير التوصيل.',
        ])->assertRedirect();

        $driver->refresh();
        $this->assertEquals(DriverAccountStatus::Suspended, $driver->account_status);

        // Reactivate
        $this->actingAs($this->admin)->post(route('admin.drivers.reactivate', $driver))->assertRedirect();
        $driver->refresh();
        $this->assertEquals(DriverAccountStatus::Active, $driver->account_status);
    }

    public function test_admin_can_add_vehicle_to_driver(): void
    {
        $driver = Driver::create([
            'name_ar' => 'إيهاب جمال',
            'national_id' => '29501011234564',
            'phone' => '01055554444',
            'license_number' => 'DL-665544',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.drivers.vehicles.store', $driver), [
            'vehicle_type_id' => $this->vehicleType->id,
            'plate_number' => 'س ع ص ٤٣٢١',
            'make' => 'Honda',
            'model' => 'CBF 150',
            'year' => 2023,
            'color' => 'Red',
        ]);

        $response->assertRedirect();
        $this->assertCount(1, $driver->vehicles);
    }

    public function test_admin_can_verify_and_reject_driver_vehicle(): void
    {
        $driver = Driver::create([
            'name_ar' => 'عادل صابر',
            'national_id' => '29601011234565',
            'phone' => '01255554444',
            'license_number' => 'DL-332211',
        ]);

        $vehicle = DriverVehicle::create([
            'driver_id' => $driver->id,
            'vehicle_type_id' => $this->vehicleType->id,
            'plate_number' => 'ط د ف ٥٦٧٨',
            'make' => 'Suzuki',
            'model' => 'GN 125',
            'verification_status' => VehicleVerificationStatus::Pending,
        ]);

        // Verify
        $this->actingAs($this->admin)->post(route('admin.driver-vehicles.verify', $vehicle))->assertRedirect();
        $vehicle->refresh();
        $this->assertEquals(VehicleVerificationStatus::Verified, $vehicle->verification_status);

        // Reject
        $this->actingAs($this->admin)->post(route('admin.driver-vehicles.reject', $vehicle), [
            'rejection_reason' => 'رخصة التسيير منتهية الصلاحية.',
        ])->assertRedirect();
        $vehicle->refresh();
        $this->assertEquals(VehicleVerificationStatus::Rejected, $vehicle->verification_status);
    }

    public function test_verify_driver_approves_vehicle_in_one_action_and_blocks_second_vehicle(): void
    {
        $driver = Driver::create([
            'name_ar' => 'خالد منصور',
            'national_id' => '29701011234561',
            'phone' => '01088887777',
            'license_number' => 'DL-888777',
            'verification_status' => DriverVerificationStatus::Pending,
            'account_status' => DriverAccountStatus::Active,
            'availability_status' => 'offline',
        ]);

        $vehicle = DriverVehicle::create([
            'driver_id' => $driver->id,
            'vehicle_type_id' => $this->vehicleType->id,
            'plate_number' => 'ق ل م 1122',
            'make' => 'Honda',
            'model' => 'CG150',
            'verification_status' => VehicleVerificationStatus::Pending,
        ]);

        // Unified verify action approves both driver and vehicle and sets driver online
        $this->actingAs($this->admin)
            ->post(route('admin.drivers.verify', $driver))
            ->assertRedirect();

        $driver->refresh();
        $vehicle->refresh();
        $this->assertEquals(DriverVerificationStatus::Verified, $driver->verification_status);
        $this->assertEquals(VehicleVerificationStatus::Verified, $vehicle->verification_status);
        $this->assertEquals($vehicle->id, $driver->active_vehicle_id);
        $this->assertEquals('online', $driver->availability_status);

        // Adding a second vehicle via Admin is blocked
        $this->actingAs($this->admin)
            ->post(route('admin.drivers.vehicles.store', $driver), [
                'vehicle_type_id' => $this->vehicleType->id,
                'plate_number' => 'س ص ط 9999',
                'make' => 'Yamaha',
                'model' => 'YBR',
            ])
            ->assertSessionHasErrors('vehicle');

        $this->assertCount(1, $driver->fresh()->vehicles);
    }
}
