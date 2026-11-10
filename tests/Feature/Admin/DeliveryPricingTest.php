<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Delivery\Enums\FuelType;
use App\Modules\Delivery\Models\DeliveryPriceEstimate;
use App\Modules\Delivery\Models\DeliveryPricingConfig;
use App\Modules\Delivery\Models\VehicleType;
use App\Services\Delivery\PricingCalculatorService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryPricingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private VehicleType $motorcycle;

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
    }

    public function test_admin_can_view_pricing_configs_index(): void
    {
        DeliveryPricingConfig::create([
            'name' => 'تسعيرة بنزين قياسية',
            'fuel_type' => FuelType::Petrol,
            'fuel_price_per_liter' => 15.00,
            'base_charge' => 25.00,
            'time_compensation_per_minute' => 0.50,
            'handling_charge' => 5.00,
            'min_suggested_price' => 30.00,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.delivery.pricing.index'));
        $response->assertOk();
        $response->assertSee('تسعيرة بنزين قياسية');
    }

    public function test_admin_can_create_pricing_config(): void
    {
        $payload = [
            'name' => 'تسعيرة وقود جديدة 2026',
            'fuel_type' => 'petrol',
            'fuel_price_per_liter' => 16.00,
            'base_charge' => 30.00,
            'time_compensation_per_minute' => 0.60,
            'handling_charge' => 5.00,
            'min_suggested_price' => 35.00,
            'is_active' => 1,
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.delivery.pricing.store'), $payload);
        $response->assertRedirect(route('admin.delivery.pricing.index'));

        $this->assertDatabaseHas('delivery_pricing_configs', [
            'name' => 'تسعيرة وقود جديدة 2026',
            'is_active' => true,
        ]);
    }

    public function test_setting_pricing_config_active_deactivates_same_fuel_type_others(): void
    {
        $first = DeliveryPricingConfig::create([
            'name' => 'تسعيرة أولى',
            'fuel_type' => FuelType::Petrol,
            'fuel_price_per_liter' => 15.00,
            'base_charge' => 25.00,
            'time_compensation_per_minute' => 0.50,
            'handling_charge' => 5.00,
            'min_suggested_price' => 30.00,
            'is_active' => true,
        ]);

        $second = DeliveryPricingConfig::create([
            'name' => 'تسعيرة ثانية',
            'fuel_type' => FuelType::Petrol,
            'fuel_price_per_liter' => 16.00,
            'base_charge' => 28.00,
            'time_compensation_per_minute' => 0.55,
            'handling_charge' => 5.00,
            'min_suggested_price' => 35.00,
            'is_active' => false,
        ]);

        $this->actingAs($this->admin)->post(route('admin.delivery.pricing.set-active', $second))->assertRedirect();

        $first->refresh();
        $second->refresh();

        $this->assertFalse($first->is_active);
        $this->assertTrue($second->is_active);
    }

    public function test_pricing_calculator_computes_exact_breakdown_and_formula(): void
    {
        $config = DeliveryPricingConfig::create([
            'name' => 'حساب دقيق',
            'fuel_type' => FuelType::Petrol,
            'fuel_price_per_liter' => 15.00,
            'base_charge' => 25.00,
            'time_compensation_per_minute' => 0.50,
            'handling_charge' => 5.00,
            'min_suggested_price' => 30.00,
            'is_active' => true,
        ]);

        $calculator = app(PricingCalculatorService::class);

        // Distance: 10 km, Duration: 20 min
        // Fuel cost per km = (15 * 3.5) / 100 = 0.525 EGP/km -> 10 km = 5.25 EGP
        // Maintenance = 10 * 0.40 = 4.00 EGP
        // Operating = 10 * 0.20 = 2.00 EGP
        // Time = 20 * 0.50 = 10.00 EGP
        // Base = 25.00 EGP
        // Handling = 5.00 EGP
        // Total = 25 + 5.25 + 4 + 2 + 10 + 5 = 51.25 EGP
        $estimate = $calculator->calculate($this->motorcycle, $config, 10.0, 20.0);

        $this->assertEquals(5.25, (float) $estimate->fuel_cost);
        $this->assertEquals(4.00, (float) $estimate->maintenance_cost);
        $this->assertEquals(2.00, (float) $estimate->operating_cost);
        $this->assertEquals(10.00, (float) $estimate->time_compensation);
        $this->assertEquals(25.00, (float) $estimate->base_charge);
        $this->assertEquals(5.00, (float) $estimate->handling_charge);
        $this->assertEquals(51.25, (float) $estimate->suggested_price);
    }

    public function test_pricing_calculator_respects_min_and_max_clamping(): void
    {
        $config = DeliveryPricingConfig::create([
            'name' => 'تسعيرة حدود',
            'fuel_type' => FuelType::Petrol,
            'fuel_price_per_liter' => 15.00,
            'base_charge' => 10.00,
            'time_compensation_per_minute' => 0.10,
            'handling_charge' => 2.00,
            'min_suggested_price' => 40.00, // high minimum
            'max_suggested_price' => 100.00,
            'is_active' => true,
        ]);

        $calculator = app(PricingCalculatorService::class);

        // Short trip: raw price would be around ~20 EGP, but min is 40.00 EGP
        $estimate = $calculator->calculate($this->motorcycle, $config, 1.0, 5.0);
        $this->assertEquals(40.00, (float) $estimate->suggested_price);
        $this->assertEquals('min', $estimate->breakdown_json['clamping']['applied_clamping']);
    }

    public function test_pricing_calculator_persists_estimate_with_snapshot(): void
    {
        $config = DeliveryPricingConfig::create([
            'name' => 'تسعيرة حفظ',
            'fuel_type' => FuelType::Petrol,
            'fuel_price_per_liter' => 15.00,
            'base_charge' => 25.00,
            'time_compensation_per_minute' => 0.50,
            'handling_charge' => 5.00,
            'min_suggested_price' => 30.00,
            'is_active' => true,
        ]);

        $calculator = app(PricingCalculatorService::class);
        $estimate = $calculator->calculate(
            $this->motorcycle,
            $config,
            5.0,
            15.0,
            [
                'merchant_lat' => 30.0444,
                'merchant_lng' => 31.2357,
                'customer_lat' => 30.0600,
                'customer_lng' => 31.2500,
            ],
            true
        );

        $this->assertDatabaseHas('delivery_price_estimates', [
            'id' => $estimate->id,
            'pricing_config_id' => $config->id,
            'vehicle_type_id' => $this->motorcycle->id,
        ]);
        $this->assertNotNull($estimate->public_id);
    }

    public function test_admin_can_render_pricing_preview_simulator(): void
    {
        DeliveryPricingConfig::create([
            'name' => 'تسعيرة معاينة',
            'fuel_type' => FuelType::Petrol,
            'fuel_price_per_liter' => 15.00,
            'base_charge' => 25.00,
            'time_compensation_per_minute' => 0.50,
            'handling_charge' => 5.00,
            'min_suggested_price' => 30.00,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.delivery.pricing.preview', [
            'distance_km' => 10,
            'duration_minutes' => 25,
        ]));

        $response->assertOk();
        $response->assertSee('10');
    }
}

