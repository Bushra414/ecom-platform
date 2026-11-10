<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Delivery\Enums\FuelType;
use App\Modules\Delivery\Models\VehicleType;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleTypeManagementTest extends TestCase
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

    public function test_admin_can_view_vehicle_types_index(): void
    {
        VehicleType::create([
            'name_ar' => 'سيارة نقل خفيف (فان)',
            'name_en' => 'Light Cargo Van',
            'fuel_type' => FuelType::Diesel,
            'avg_consumption_per_100km' => 7.5,
            'fuel_price_reference' => 13.50,
            'maintenance_cost_per_km' => 1.20,
            'other_operating_cost_per_km' => 0.50,
            'max_weight_kg' => 500,
            'max_length_cm' => 180,
            'max_width_cm' => 120,
            'max_height_cm' => 120,
            'base_compensation' => 60.00,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.vehicle-types.index'));
        $response->assertOk();
        $response->assertSee('Light Cargo Van');
    }

    public function test_admin_can_create_vehicle_type(): void
    {
        $payload = [
            'name_ar' => 'تروسيكل بضائع',
            'name_en' => 'Cargo Tricycle',
            'fuel_type' => 'petrol',
            'avg_consumption_per_100km' => 4.5,
            'fuel_price_reference' => 15.00,
            'maintenance_cost_per_km' => 0.60,
            'other_operating_cost_per_km' => 0.30,
            'max_weight_kg' => 150,
            'max_length_cm' => 100,
            'max_width_cm' => 80,
            'max_height_cm' => 80,
            'base_compensation' => 35.00,
            'is_active' => 1,
            'sort_order' => 2,
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.vehicle-types.store'), $payload);
        $response->assertRedirect(route('admin.vehicle-types.index'));

        $this->assertDatabaseHas('vehicle_types', [
            'name_ar' => 'تروسيكل بضائع',
            'fuel_type' => 'petrol',
        ]);
    }

    public function test_admin_can_update_vehicle_type(): void
    {
        $type = VehicleType::create([
            'name_ar' => 'سكوتر كهربائي',
            'name_en' => 'E-Scooter',
            'fuel_type' => FuelType::Electric,
            'avg_consumption_per_100km' => 2.0,
            'fuel_price_reference' => 3.00,
            'maintenance_cost_per_km' => 0.20,
            'other_operating_cost_per_km' => 0.10,
            'max_weight_kg' => 15,
            'max_length_cm' => 30,
            'max_width_cm' => 30,
            'max_height_cm' => 30,
            'base_compensation' => 18.00,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.vehicle-types.update', $type), [
            'name_ar' => 'سكوتر كهربائي سريع',
            'name_en' => 'Fast E-Scooter',
            'fuel_type' => 'electric',
            'avg_consumption_per_100km' => 2.5,
            'fuel_price_reference' => 3.50,
            'maintenance_cost_per_km' => 0.25,
            'other_operating_cost_per_km' => 0.15,
            'max_weight_kg' => 20,
            'max_length_cm' => 35,
            'max_width_cm' => 35,
            'max_height_cm' => 35,
            'base_compensation' => 22.00,
            'is_active' => 1,
            'sort_order' => 1,
        ]);

        $response->assertRedirect(route('admin.vehicle-types.index'));
        $type->refresh();

        $this->assertEquals('سكوتر كهربائي سريع', $type->name_ar);
        $this->assertEquals(22.00, (float) $type->base_compensation);
    }

    public function test_admin_can_toggle_vehicle_type_active(): void
    {
        $type = VehicleType::create([
            'name_ar' => 'مركبة تجريبية',
            'fuel_type' => FuelType::Petrol,
            'avg_consumption_per_100km' => 5.0,
            'fuel_price_reference' => 15.00,
            'maintenance_cost_per_km' => 0.50,
            'other_operating_cost_per_km' => 0.20,
            'max_weight_kg' => 50,
            'max_length_cm' => 50,
            'max_width_cm' => 50,
            'max_height_cm' => 50,
            'base_compensation' => 25.00,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.vehicle-types.toggle-active', $type));
        $response->assertRedirect();

        $type->refresh();
        $this->assertFalse($type->is_active);
    }
}

