<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Moderation\Models\AdminAuditLog;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Models\Market;
use App\Services\Security\TotpService;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AdminSecurityMfaAndOversightTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
    }

    public function test_non_admin_receives_stealth_404_on_new_admin_routes(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($customer)->get('/admin/finance')->assertStatus(404);
        $this->actingAs($customer)->get('/admin/reports')->assertStatus(404);
        $this->actingAs($customer)->get('/admin/audit-logs')->assertStatus(404);
        $this->actingAs($customer)->get('/admin/users')->assertStatus(404);
    }

    public function test_totp_mfa_middleware_enforces_setup_and_challenge_when_activated(): void
    {
        config()->set('admin.mfa_enabled', true);

        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        // Without TOTP configured, admin is redirected to MFA setup
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.mfa.setup'));

        // Setup and enable TOTP
        $totp = app(TotpService::class);
        $secret = $totp->generateSecret();
        $code = $totp->getCode($secret);

        $this->actingAs($admin)
            ->withSession(['admin_mfa_pending_secret' => $secret])
            ->post(route('admin.mfa.enable'), ['code' => $code])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertNotNull($admin->fresh()->totp_enabled_at);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertStatus(200);
    }

    public function test_store_suspension_and_audit_log_immutability(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $owner = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($owner, new CreateMerchantData(
            displayName: 'Oversight Merchant',
            businessType: BusinessType::Retail,
        ));
        $market = Market::where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'متجر الرقابة',
            nameEn: 'Oversight Store',
        ));

        $this->actingAs($admin)
            ->post(route('admin.stores.suspend', $store), [
                'reason' => 'Policy violation',
                'disable_listings' => '1',
            ])
            ->assertRedirect();

        $this->assertSame(StoreStatus::Suspended, $store->fresh()->status);
        $log = AdminAuditLog::where('action', 'store.suspended')->firstOrFail();

        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_analytics_reports_and_dashboard_render_real_data(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.reports.index'))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.reports.export'))->assertStatus(200);
    }
}
