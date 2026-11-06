<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiPortalRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_guest_can_access_merchant_register_page_in_both_locales(): void
    {
        $responseEn = $this->get('/merchant/register');
        $responseEn->assertStatus(200);
        $responseEn->assertViewIs('auth.register');

        $responseAr = $this->get('/ar/merchant/register');
        $responseAr->assertStatus(200);
        $responseAr->assertViewIs('auth.register');
    }

    public function test_super_admin_can_access_admin_portal_in_both_locales(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $responseEn = $this->actingAs($admin)->get('/admin/dashboard');
        $responseEn->assertStatus(200);
        $responseEn->assertViewIs('admin.dashboard');

        $responseAr = $this->actingAs($admin)->get('/ar/admin/dashboard');
        $responseAr->assertStatus(200);
        $responseAr->assertViewIs('admin.dashboard');
    }

    public function test_customer_is_forbidden_from_admin_portal(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $response = $this->actingAs($customer)->get('/admin/dashboard');
        $response->assertStatus(404);
    }

    public function test_merchant_can_access_merchant_portal_in_both_locales(): void
    {
        $merchant = User::factory()->create();
        $merchant->assignRole('merchant');

        $responseEn = $this->actingAs($merchant)->get('/merchant/dashboard');
        $responseEn->assertStatus(200);
        $responseEn->assertViewIs('merchant.dashboard');
        $responseEn->assertSee('Merchant Hub');

        $responseAr = $this->actingAs($merchant)->get('/ar/merchant/dashboard');
        $responseAr->assertStatus(200);
        $responseAr->assertViewIs('merchant.dashboard');
    }

    public function test_customer_is_forbidden_from_merchant_portal(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $response = $this->actingAs($customer)->get('/merchant/dashboard');
        $response->assertStatus(403);
    }

    public function test_super_admin_has_access_to_merchant_portal(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $response = $this->actingAs($admin)->get('/merchant/dashboard');
        $response->assertStatus(200);
        $response->assertViewIs('merchant.dashboard');
    }

    public function test_customer_can_access_customer_portal_in_both_locales(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $responseEn = $this->actingAs($customer)->get('/customer/dashboard');
        $responseEn->assertStatus(200);
        $responseEn->assertViewIs('customer.dashboard');

        $responseAr = $this->actingAs($customer)->get('/ar/customer/dashboard');
        $responseAr->assertStatus(200);
        $responseAr->assertViewIs('customer.dashboard');
    }

    public function test_admin_portal_is_hidden_with_404_from_public_and_guests(): void
    {
        $this->get('/admin/dashboard')->assertStatus(404);
        $this->get('/ar/admin/dashboard')->assertStatus(404);
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/ar/admin')->assertRedirect('/ar/admin/login');

        // Dedicated admin login is accessible
        $this->get('/admin/login')->assertStatus(200)->assertViewIs('admin.auth.login');
        $this->get('/ar/admin/login')->assertStatus(200)->assertViewIs('admin.auth.login');
    }

    public function test_unauthenticated_guest_is_redirected_to_login_from_customer_and_merchant_portals(): void
    {
        $this->get('/merchant/dashboard')->assertRedirect('/login');
        $this->get('/customer/dashboard')->assertRedirect('/login');
    }

    public function test_storefront_works_directly_on_root_slash_route(): void
    {
        $responseEn = $this->get('/');
        $responseEn->assertStatus(200);
        $responseEn->assertViewIs('store.index');

        $responseAr = $this->get('/ar');
        $responseAr->assertStatus(200);
        $responseAr->assertViewIs('store.index');

        $responseStore = $this->get('/store');
        $responseStore->assertStatus(200);
        $responseStore->assertViewIs('store.index');
    }

    public function test_shared_login_page_has_unified_credentials_and_registration_portal_selector(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('id="portal-hidden-input"', false);
        $response->assertSee('customer@shoppingstreets.eg');
        $response->assertSee('merchant@shoppingstreets.eg');

        // Admin demo credentials must NOT be exposed on public login page
        $response->assertDontSee('admin@shoppingstreets.eg');

        // Registration form maintains role selector for customer and merchant
        $response->assertSee('id="reg-portal-btn-customer"', false);
        $response->assertSee('id="reg-portal-btn-merchant"', false);
    }
}
