<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Delivery\Enums\DriverAccountStatus;
use App\Modules\Delivery\Enums\DriverVerificationStatus;
use App\Modules\Delivery\Enums\FuelType;
use App\Modules\Delivery\Enums\VehicleVerificationStatus;
use App\Modules\Delivery\Models\DeliveryMatchingConfig;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Delivery\Models\DriverVehicle;
use App\Modules\Delivery\Models\VehicleType;
use App\Services\Delivery\ProximityMatchingService;
use App\Services\Delivery\RouteDistanceService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProximityMatchingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private VehicleType $motorcycle;
    private VehicleType $cargoVan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('super_admin');

        $this->motorcycle = VehicleType::create([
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
            'base_compensation' => 25.00,
            'is_active' => true,
        ]);

        $this->cargoVan = VehicleType::create([
            'name_ar' => 'فان بضائع',
            'name_en' => 'Cargo Van',
            'fuel_type' => FuelType::Diesel,
            'avg_consumption_per_100km' => 9.0,
            'fuel_price_reference' => 11.50,
            'maintenance_cost_per_km' => 1.20,
            'other_operating_cost_per_km' => 0.50,
            'max_weight_kg' => 800,
            'max_length_cm' => 200,
            'max_width_cm' => 120,
            'max_height_cm' => 120,
            'base_compensation' => 80.00,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_view_matching_configs_index(): void
    {
        DeliveryMatchingConfig::create([
            'name' => 'إعدادات مطابقة وسط البلد',
            'initial_radius_km' => 3.0,
            'radius_expansion_km' => 2.0,
            'max_radius_km' => 15.0,
            'max_drivers_per_batch' => 10,
            'max_location_age_minutes' => 30,
            'required_driver_verification_status' => 'verified',
            'required_vehicle_verification_status' => 'verified',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.delivery.matching.index'));
        $response->assertOk();
        $response->assertSee('إعدادات مطابقة وسط البلد');
    }

    public function test_admin_can_create_matching_config(): void
    {
        $payload = [
            'name' => 'بروفايل مطابقة الإسكندرية',
            'initial_radius_km' => 4.0,
            'radius_expansion_km' => 2.5,
            'max_radius_km' => 20.0,
            'max_drivers_per_batch' => 15,
            'max_location_age_minutes' => 45,
            'required_driver_verification_status' => 'verified',
            'required_vehicle_verification_status' => 'verified',
            'is_active' => 1,
            'notes' => 'تكوين خاص بالمناطق الساحلية',
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.delivery.matching.store'), $payload);
        $response->assertRedirect(route('admin.delivery.matching.index'));

        $this->assertDatabaseHas('delivery_matching_configs', [
            'name' => 'بروفايل مطابقة الإسكندرية',
            'is_active' => true,
            'max_radius_km' => 20.0,
        ]);
    }

    public function test_admin_can_activate_matching_config_and_deactivate_others(): void
    {
        $first = DeliveryMatchingConfig::create([
            'name' => 'بروفايل قديم',
            'initial_radius_km' => 3.0,
            'radius_expansion_km' => 2.0,
            'max_radius_km' => 15.0,
            'max_drivers_per_batch' => 10,
            'max_location_age_minutes' => 30,
            'required_driver_verification_status' => 'verified',
            'required_vehicle_verification_status' => 'verified',
            'is_active' => true,
        ]);

        $second = DeliveryMatchingConfig::create([
            'name' => 'بروفايل جديد نشط',
            'initial_radius_km' => 5.0,
            'radius_expansion_km' => 3.0,
            'max_radius_km' => 25.0,
            'max_drivers_per_batch' => 12,
            'max_location_age_minutes' => 20,
            'required_driver_verification_status' => 'verified',
            'required_vehicle_verification_status' => 'verified',
            'is_active' => false,
        ]);

        $this->actingAs($this->admin)->post(route('admin.delivery.matching.set-active', $second))->assertRedirect();

        $first->refresh();
        $second->refresh();

        $this->assertFalse($first->is_active);
        $this->assertTrue($second->is_active);
    }

    public function test_matching_service_ranks_eligible_drivers_by_proximity(): void
    {
        $config = DeliveryMatchingConfig::create([
            'name' => 'اختبار التقارب',
            'initial_radius_km' => 3.0,
            'radius_expansion_km' => 2.0,
            'max_radius_km' => 15.0,
            'max_drivers_per_batch' => 5,
            'max_location_age_minutes' => 30,
            'required_driver_verification_status' => 'verified',
            'required_vehicle_verification_status' => 'verified',
            'is_active' => true,
        ]);

        // Driver 1: Near merchant
        $driverNear = Driver::create([
            'name_ar' => 'سائق قريب',
            'national_id' => '29001011111111',
            'phone' => '01011111111',
            'license_number' => 'DL-11111',
            'verification_status' => DriverVerificationStatus::Verified,
            'account_status' => DriverAccountStatus::Active,
        ]);
        DriverVehicle::create([
            'driver_id' => $driverNear->id,
            'vehicle_type_id' => $this->motorcycle->id,
            'plate_number' => 'أ أ 1',
            'make' => 'Honda',
            'model' => 'Ace',
            'year' => 2022,
            'verification_status' => VehicleVerificationStatus::Verified,
            'is_active' => true,
        ]);

        // Driver 2: Far from merchant
        $driverFar = Driver::create([
            'name_ar' => 'سائق بعيد',
            'national_id' => '29001012222222',
            'phone' => '01022222222',
            'license_number' => 'DL-22222',
            'verification_status' => DriverVerificationStatus::Verified,
            'account_status' => DriverAccountStatus::Active,
        ]);
        DriverVehicle::create([
            'driver_id' => $driverFar->id,
            'vehicle_type_id' => $this->motorcycle->id,
            'plate_number' => 'ب ب 2',
            'make' => 'Bajaj',
            'model' => 'Boxer',
            'year' => 2021,
            'verification_status' => VehicleVerificationStatus::Verified,
            'is_active' => true,
        ]);

        $service = app(ProximityMatchingService::class);

        // Merchant location: Downtown Cairo (30.0444, 31.2357)
        // Near driver: 30.0450, 31.2360 (~0.07 km)
        // Far driver: 30.0800, 31.2900 (~6.6 km)
        $overrideCoordinates = [
            $driverNear->id => ['lat' => 30.0450, 'lng' => 31.2360],
            $driverFar->id => ['lat' => 30.0800, 'lng' => 31.2900],
        ];

        $matched = $service->findEligibleDrivers(
            30.0444,
            31.2357,
            $config,
            null,
            $overrideCoordinates
        );

        $this->assertCount(2, $matched);
        $this->assertEquals($driverNear->id, $matched[0]['driver']->id);
        $this->assertEquals($driverFar->id, $matched[1]['driver']->id);
        $this->assertTrue($matched[0]['distance_km'] < $matched[1]['distance_km']);
        $this->assertEquals(1, $matched[0]['ring']); // Within initial radius (3 km)
        $this->assertTrue($matched[1]['ring'] > 1);  // Beyond initial radius
    }

    public function test_matching_service_excludes_unverified_drivers_and_unverified_vehicles(): void
    {
        $config = DeliveryMatchingConfig::create([
            'name' => 'مطابقة تحقق صارم',
            'initial_radius_km' => 5.0,
            'radius_expansion_km' => 2.0,
            'max_radius_km' => 20.0,
            'max_drivers_per_batch' => 10,
            'max_location_age_minutes' => 30,
            'required_driver_verification_status' => 'verified',
            'required_vehicle_verification_status' => 'verified',
            'is_active' => true,
        ]);

        // 1. Eligible Driver (Verified driver + Verified vehicle)
        $eligibleDriver = Driver::create([
            'name_ar' => 'سائق مؤهل',
            'national_id' => '29001013333333',
            'phone' => '01033333333',
            'license_number' => 'DL-33333',
            'verification_status' => DriverVerificationStatus::Verified,
            'account_status' => DriverAccountStatus::Active,
        ]);
        DriverVehicle::create([
            'driver_id' => $eligibleDriver->id,
            'vehicle_type_id' => $this->motorcycle->id,
            'plate_number' => 'ج ج 3',
            'make' => 'Honda',
            'model' => 'Ace',
            'year' => 2022,
            'verification_status' => VehicleVerificationStatus::Verified,
            'is_active' => true,
        ]);

        // 2. Pending Driver (Not verified)
        $pendingDriver = Driver::create([
            'name_ar' => 'سائق قيد المراجعة',
            'national_id' => '29001014444444',
            'phone' => '01044444444',
            'license_number' => 'DL-44444',
            'verification_status' => DriverVerificationStatus::Pending,
            'account_status' => DriverAccountStatus::Active,
        ]);
        DriverVehicle::create([
            'driver_id' => $pendingDriver->id,
            'vehicle_type_id' => $this->motorcycle->id,
            'plate_number' => 'د د 4',
            'make' => 'Honda',
            'model' => 'Ace',
            'year' => 2022,
            'verification_status' => VehicleVerificationStatus::Verified,
            'is_active' => true,
        ]);

        // 3. Verified driver with Pending vehicle
        $driverPendingVehicle = Driver::create([
            'name_ar' => 'سائق بمركبة غير مؤكدة',
            'national_id' => '29001015555555',
            'phone' => '01055555555',
            'license_number' => 'DL-55555',
            'verification_status' => DriverVerificationStatus::Verified,
            'account_status' => DriverAccountStatus::Active,
        ]);
        DriverVehicle::create([
            'driver_id' => $driverPendingVehicle->id,
            'vehicle_type_id' => $this->motorcycle->id,
            'plate_number' => 'هـ هـ 5',
            'make' => 'Honda',
            'model' => 'Ace',
            'year' => 2022,
            'verification_status' => VehicleVerificationStatus::Pending,
            'is_active' => true,
        ]);

        // 4. Suspended driver
        $suspendedDriver = Driver::create([
            'name_ar' => 'سائق موقوف',
            'national_id' => '29001016666666',
            'phone' => '01066666666',
            'license_number' => 'DL-66666',
            'verification_status' => DriverVerificationStatus::Verified,
            'account_status' => DriverAccountStatus::Suspended,
        ]);
        DriverVehicle::create([
            'driver_id' => $suspendedDriver->id,
            'vehicle_type_id' => $this->motorcycle->id,
            'plate_number' => 'و و 6',
            'make' => 'Honda',
            'model' => 'Ace',
            'year' => 2022,
            'verification_status' => VehicleVerificationStatus::Verified,
            'is_active' => true,
        ]);

        $service = app(ProximityMatchingService::class);
        $matched = $service->findEligibleDrivers(30.0444, 31.2357, $config);

        $matchedDriverIds = $matched->pluck('driver.id')->all();

        $this->assertContains($eligibleDriver->id, $matchedDriverIds);
        $this->assertNotContains($pendingDriver->id, $matchedDriverIds);
        $this->assertNotContains($driverPendingVehicle->id, $matchedDriverIds);
        $this->assertNotContains($suspendedDriver->id, $matchedDriverIds);
    }

    public function test_matching_service_filters_by_required_weight_capacity(): void
    {
        $config = DeliveryMatchingConfig::create([
            'name' => 'مطابقة سعة الحمولة',
            'initial_radius_km' => 10.0,
            'radius_expansion_km' => 5.0,
            'max_radius_km' => 25.0,
            'max_drivers_per_batch' => 10,
            'max_location_age_minutes' => 30,
            'required_driver_verification_status' => 'verified',
            'required_vehicle_verification_status' => 'verified',
            'is_active' => true,
        ]);

        // Motorcycle driver (max 20 kg)
        $motorcycleDriver = Driver::create([
            'name_ar' => 'سائق دراجة',
            'national_id' => '29001017777777',
            'phone' => '01077777777',
            'license_number' => 'DL-77777',
            'verification_status' => DriverVerificationStatus::Verified,
            'account_status' => DriverAccountStatus::Active,
        ]);
        DriverVehicle::create([
            'driver_id' => $motorcycleDriver->id,
            'vehicle_type_id' => $this->motorcycle->id,
            'plate_number' => 'ز ز 7',
            'make' => 'Yamaha',
            'model' => 'Cruiser',
            'year' => 2023,
            'verification_status' => VehicleVerificationStatus::Verified,
            'is_active' => true,
        ]);

        // Van driver (max 800 kg)
        $vanDriver = Driver::create([
            'name_ar' => 'سائق فان نقل',
            'national_id' => '29001018888888',
            'phone' => '01088888888',
            'license_number' => 'DL-88888',
            'verification_status' => DriverVerificationStatus::Verified,
            'account_status' => DriverAccountStatus::Active,
        ]);
        DriverVehicle::create([
            'driver_id' => $vanDriver->id,
            'vehicle_type_id' => $this->cargoVan->id,
            'plate_number' => 'ح ح 8',
            'make' => 'Chevrolet',
            'model' => 'Move',
            'year' => 2023,
            'verification_status' => VehicleVerificationStatus::Verified,
            'is_active' => true,
        ]);

        $service = app(ProximityMatchingService::class);

        // Required order weight: 50 kg -> should exclude motorcycle (20 kg) and keep van (800 kg)
        $matched = $service->findEligibleDrivers(
            30.0444,
            31.2357,
            $config,
            50.0 // 50 kg
        );

        $matchedDriverIds = $matched->pluck('driver.id')->all();

        $this->assertNotContains($motorcycleDriver->id, $matchedDriverIds);
        $this->assertContains($vanDriver->id, $matchedDriverIds);
    }

    public function test_admin_can_render_matching_preview_simulator(): void
    {
        DeliveryMatchingConfig::create([
            'name' => 'معاينة محاكي المطابقة',
            'initial_radius_km' => 3.0,
            'radius_expansion_km' => 2.0,
            'max_radius_km' => 15.0,
            'max_drivers_per_batch' => 10,
            'max_location_age_minutes' => 30,
            'required_driver_verification_status' => 'verified',
            'required_vehicle_verification_status' => 'verified',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.delivery.matching.preview', [
            'merchant_lat' => 30.0444,
            'merchant_lng' => 31.2357,
            'required_weight_kg' => 10,
        ]));

        $response->assertOk();
        $response->assertSee('30.0444');
    }
}

