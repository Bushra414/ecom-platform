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
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DriverDocumentPreviewTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('super_admin');
    }

    public function test_admin_can_preview_driver_and_vehicle_uploaded_documents(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $idFrontPath = 'driver_documents/123/id-front.jpg';
        $licensePdfPath = 'driver_documents/123/license.pdf';
        $vehiclePhotoPath = 'driver_vehicles/123/vehicle.jpg';
        $regDocPath = 'driver_vehicles/123/reg.pdf';

        Storage::disk('local')->put($idFrontPath, "\xFF\xD8\xFF\xE0fake-jpg-content");
        Storage::disk('local')->put($licensePdfPath, '%PDF-1.4 fake pdf content');
        Storage::disk('public')->put($vehiclePhotoPath, "\xFF\xD8\xFF\xE0fake-vehicle-jpg");
        Storage::disk('local')->put($regDocPath, '%PDF-1.4 fake reg pdf');

        $driver = Driver::create([
            'name_ar' => 'سائق تجريبي',
            'name_en' => 'Test Driver',
            'national_id' => '29901011234567',
            'phone' => '+201012345678',
            'license_number' => 'LIC-12345',
            'national_id_front_key' => $idFrontPath,
            'license_front_key' => $licensePdfPath,
            'verification_status' => DriverVerificationStatus::Pending,
            'account_status' => DriverAccountStatus::Active,
        ]);

        $vt = VehicleType::create([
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

        $vehicle = DriverVehicle::create([
            'driver_id' => $driver->id,
            'vehicle_type_id' => $vt->id,
            'plate_number' => 'ABC-123',
            'make' => 'Honda',
            'model' => 'CG150',
            'vehicle_photo_key' => $vehiclePhotoPath,
            'registration_doc_key' => $regDocPath,
            'verification_status' => VehicleVerificationStatus::Pending,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.drivers.show', $driver))
            ->assertOk()
            ->assertSee(route('admin.drivers.documents.preview', [$driver, 'documentType' => 'national_id_front']), false)
            ->assertSee(route('admin.drivers.documents.preview', [$driver, 'documentType' => 'license_front']), false)
            ->assertSee(route('admin.driver-vehicles.documents.preview', [$vehicle, 'documentType' => 'vehicle_photo']), false)
            ->assertSee(route('admin.driver-vehicles.documents.preview', [$vehicle, 'documentType' => 'registration_doc']), false);

        $this->actingAs($this->admin)
            ->get(route('admin.drivers.documents.preview', [$driver, 'documentType' => 'national_id_front']))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'inline');

        $this->actingAs($this->admin)
            ->get(route('admin.drivers.documents.preview', [$driver, 'documentType' => 'license_front']))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'inline');

        $this->actingAs($this->admin)
            ->get(route('admin.driver-vehicles.documents.preview', [$vehicle, 'documentType' => 'vehicle_photo']))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'inline');

        $this->actingAs($this->admin)
            ->get(route('admin.driver-vehicles.documents.preview', [$vehicle, 'documentType' => 'registration_doc']))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'inline');

        $this->actingAs($this->admin)
            ->get(route('admin.drivers.documents.preview', [$driver, 'documentType' => 'invalid_field']))
            ->assertNotFound();
    }

    public function test_non_admin_cannot_preview_driver_documents(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $driver = Driver::create([
            'name_ar' => 'سائق',
            'national_id' => '29901011234568',
            'phone' => '+201012345679',
            'license_number' => 'LIC-99999',
            'verification_status' => DriverVerificationStatus::Pending,
            'account_status' => DriverAccountStatus::Active,
        ]);

        $this->actingAs($customer)
            ->get(route('admin.drivers.documents.preview', [$driver, 'documentType' => 'national_id_front']))
            ->assertNotFound();
    }
}
