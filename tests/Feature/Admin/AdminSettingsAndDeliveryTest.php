<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Delivery\Models\DeliverySubsidyRule;
use App\Modules\Delivery\Models\DeliveryTransaction;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Delivery\Services\CustomerDeliveryPricingService;
use App\Modules\Delivery\Services\DriverReconciliationService;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\OrderFulfillmentService;
use App\Services\Settings\PlatformSettingsService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminSettingsAndDeliveryTest extends TestCase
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

    public function test_persistent_settings_default_to_10_percent_commission_and_record_history(): void
    {
        $settings = app(PlatformSettingsService::class);
        $this->assertSame(10.0, $settings->getFloat('marketplace.commission_rate'));

        // OrderFulfillmentService fallback is now 10.00%
        $suborder = new Suborder(['merchant_id' => 999999, 'store_id' => 999999]);
        $this->assertSame(10.0, app(OrderFulfillmentService::class)->resolveCommissionRate($suborder));

        $this->actingAs($this->admin)
            ->post(route('admin.settings.marketplace.update'), [
                'platform_name' => 'Shaabyati Egypt',
                'default_locale' => 'ar',
                'available_locales' => ['ar', 'en'],
                'default_currency' => 'EGP',
                'commission_rate' => 12.5,
                'min_order_value' => 100,
                'reason' => 'Q1 fee update',
            ])
            ->assertRedirect();

        $this->assertSame(12.5, app(PlatformSettingsService::class)->getFloat('marketplace.commission_rate'));
        $this->assertDatabaseHas('platform_setting_histories', [
            'key' => 'marketplace.commission_rate',
            'new_value' => '12.5',
            'reason' => 'Q1 fee update',
        ]);
    }

    public function test_customer_delivery_pricing_calculates_11_egp_per_km_weight_limit_and_subsidies(): void
    {
        DeliverySubsidyRule::create([
            'name_en' => 'Orders over 1000 EGP',
            'name_ar' => 'دعم الطلبات فوق 1000',
            'min_order_value' => 1000,
            'subsidy_type' => 'fixed',
            'subsidy_value' => 20,
            'max_platform_subsidy' => 20,
            'priority' => 1,
            'is_active' => true,
        ]);

        $service = app(CustomerDeliveryPricingService::class);

        $result = $service->calculate(
            pickupLocations: [
                ['lat' => 30.0444, 'lng' => 31.2357, 'label' => 'Store A'],
                ['lat' => 30.0500, 'lng' => 31.2400, 'label' => 'Store B'],
            ],
            customerLat: 30.0600,
            customerLng: 31.2500,
            merchandiseSubtotal: 1500.0,
            totalWeightKg: 8.5,
        );

        $this->assertTrue($result['valid']);
        $this->assertTrue($result['weight_eligible']);
        $this->assertSame(2, $result['participating_stores_count']);
        $this->assertSame(11.0, $result['rate_per_km']);
        $this->assertSame('haversine_straight_line_approximation', $result['distance_source']);
        $this->assertEqualsWithDelta(round($result['delivery_distance_km'] * 11.0, 2), $result['gross_delivery_cost'], 0.01);
        $this->assertSame(20.0, $result['platform_subsidy']);
        $this->assertEqualsWithDelta(max(0.0, $result['gross_delivery_cost'] - 20.0), $result['customer_contribution'], 0.01);

        // Weight over 20kg fails eligibility
        $overweight = $service->calculate(
            pickupLocations: [['lat' => 30.0444, 'lng' => 31.2357]],
            customerLat: 30.0600,
            customerLng: 31.2500,
            merchandiseSubtotal: 500.0,
            totalWeightKg: 25.0,
        );
        $this->assertFalse($overweight['valid']);
        $this->assertFalse($overweight['weight_eligible']);
    }

    public function test_driver_cash_and_compensation_reconciliation_prevents_duplicates(): void
    {
        $driver = Driver::create([
            'name_ar' => 'أحمد المندوب',
            'name_en' => 'Ahmed Driver',
            'national_id' => '29001011234567',
            'phone' => '01012345678',
            'license_number' => 'LIC-991',
            'verification_status' => 'verified',
            'account_status' => 'active',
            'availability_status' => 'available',
        ]);

        $customer = User::factory()->create();
        $order = Order::create([
            'order_number' => 'ORD-DLV-1',
            'customer_id' => $customer->id,
            'status' => 'completed',
            'payment_status' => 'paid',
            'subtotal' => 500,
            'shipping_fee' => 33,
            'discount_amount' => 0,
            'total_amount' => 533,
        ]);

        $tx = DeliveryTransaction::create([
            'order_id' => $order->id,
            'driver_id' => $driver->id,
            'gross_delivery_cost' => 33,
            'platform_subsidy' => 10,
            'customer_contribution' => 23,
            'driver_compensation' => 25,
            'cash_collected' => 523,
            'cash_handed_over' => 0,
            'reconciliation_status' => 'pending',
            'handoff_status' => 'outstanding',
        ]);

        $rec = app(DriverReconciliationService::class)->confirmCashHandoff(
            driver: $driver,
            admin: $this->admin,
            periodStart: Carbon::today()->subDay(),
            periodEnd: Carbon::today()->addDay(),
            notes: 'Verified cash handover',
        );

        $this->assertSame('25.0000', $rec->net_balance);
        $this->assertSame('settled', $tx->fresh()->handoff_status);
        $this->assertSame('pending', $tx->fresh()->reconciliation_status);
    }
}
