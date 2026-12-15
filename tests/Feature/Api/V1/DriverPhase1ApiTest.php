<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Modules\Delivery\Enums\DriverAccountStatus;
use App\Modules\Delivery\Enums\DriverVerificationStatus;
use App\Modules\Delivery\Enums\FuelType;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Delivery\Models\VehicleType;
use App\Modules\Identity\Otp\Contracts\SmsProvider;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DriverPhase1ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_driver_phone_otp_login_and_auto_link_admin_driver(): void
    {
        $adminDriver = Driver::create([
            'name_ar' => 'محمود السائق',
            'name_en' => 'Mahmoud Driver',
            'national_id' => '29501011234567',
            'phone' => '+201012345678',
            'license_number' => 'LIC-99881',
            'verification_status' => DriverVerificationStatus::Pending,
            'account_status' => DriverAccountStatus::Active,
            'created_by_admin' => true,
        ]);

        $capturedCode = null;
        $this->app->instance(SmsProvider::class, new class($capturedCode) implements SmsProvider
        {
            public function __construct(private ?string &$captured) {}

            public function sendOtp(string $phone, string $code): bool
            {
                $this->captured = $code;

                return true;
            }
        });

        $this->postJson('/api/v1/driver/auth/send-otp', [
            'phone' => '01012345678',
        ])->assertOk()->assertJsonPath('data.otp_sent', true);

        $this->assertNotNull($capturedCode);

        // Wrong OTP rejected
        $this->postJson('/api/v1/driver/auth/verify-otp', [
            'phone' => '01012345678',
            'otp_code' => '000000',
        ])->assertUnprocessable();

        // Correct OTP authenticates, links admin-created Driver, and assigns driver role
        $res = $this->postJson('/api/v1/driver/auth/verify-otp', [
            'phone' => '01012345678',
            'otp_code' => $capturedCode,
        ])->assertOk()
            ->assertJsonPath('data.driver.id', $adminDriver->public_id)
            ->assertJsonPath('data.driver.can_go_online', false);

        $token = $res->json('data.token');
        $this->assertNotEmpty($token);

        $adminDriver->refresh();
        $this->assertNotNull($adminDriver->user_id);
        $this->assertTrue($adminDriver->user->hasRole('driver'));

        $this->withToken($token)->getJson('/api/v1/driver/me')
            ->assertOk()
            ->assertJsonPath('data.driver.id', $adminDriver->public_id);
    }

    public function test_driver_onboarding_documents_and_vehicle_registration(): void
    {
        Storage::fake('public');

        $vehicleType = VehicleType::create([
            'name_ar' => 'موتوسيكل',
            'name_en' => 'Motorcycle',
            'fuel_type' => FuelType::Petrol,
            'max_weight_kg' => 25,
            'base_compensation' => 25,
            'is_active' => true,
        ]);

        $driverUser = User::factory()->create(['phone' => '+201055566677']);
        $driverUser->assignRole('driver');
        Sanctum::actingAs($driverUser);

        $this->getJson('/api/v1/driver/onboarding')
            ->assertOk()
            ->assertJsonPath('data.personal_completed', false)
            ->assertJsonPath('data.verification_status', 'incomplete');

        // Step 1: Personal profile
        $this->patchJson('/api/v1/driver/profile', [
            'name_ar' => 'كريم السائق',
            'name_en' => 'Karim Driver',
            'national_id' => '29905051234567',
            'license_number' => 'LIC-44556',
        ])->assertOk()
            ->assertJsonPath('data.national_id', '29905051234567');

        // Step 2: Documents upload
        $fakePng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $this->post('/api/v1/driver/documents', [
            'national_id_front' => UploadedFile::fake()->createWithContent('id_front.png', $fakePng),
            'national_id_back' => UploadedFile::fake()->createWithContent('id_back.png', $fakePng),
            'license_front' => UploadedFile::fake()->createWithContent('lic_front.png', $fakePng),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.has_national_id_front', true)
            ->assertJsonPath('data.has_license_front', true);

        // Step 3: Vehicle types & vehicle registration
        $this->getJson('/api/v1/driver/vehicle-types')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->postJson('/api/v1/driver/vehicles', [
            'vehicle_type_id' => $vehicleType->id,
            'plate_number' => 'أ ب ج 1234',
            'make' => 'Bajaj',
            'model' => 'Boxer 150',
            'year' => 2024,
            'color' => 'Black',
        ])->assertCreated()
            ->assertJsonCount(1, 'data.vehicles')
            ->assertJsonPath('data.can_go_online', false);

        $this->getJson('/api/v1/driver/onboarding')
            ->assertOk()
            ->assertJsonPath('data.personal_completed', true)
            ->assertJsonPath('data.documents_completed', true)
            ->assertJsonPath('data.vehicle_completed', true)
            ->assertJsonPath('data.verification_status', 'pending');
    }

    public function test_customer_and_merchant_cannot_access_driver_routes(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        Sanctum::actingAs($customer);
        $this->getJson('/api/v1/driver/me')->assertForbidden();
        $this->getJson('/api/v1/driver/onboarding')->assertForbidden();

        $merchant = User::factory()->create();
        $merchant->assignRole('merchant');
        Sanctum::actingAs($merchant);
        $this->getJson('/api/v1/driver/vehicles')->assertForbidden();
    }
}
