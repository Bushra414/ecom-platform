<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_admin_can_access_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'name' => 'Market Admin',
        ]);
        $admin->assignRole('admin');

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertViewIs('admin.dashboard');
        $response->assertSee('Market Admin');
    }

    public function test_super_admin_can_access_admin_dashboard(): void
    {
        $superAdmin = User::factory()->create([
            'name' => 'Super Chief',
        ]);
        $superAdmin->assignRole('super_admin');

        $response = $this->actingAs($superAdmin)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertViewIs('admin.dashboard');
        $response->assertSee('Super Chief');
    }

    public function test_regular_customer_cannot_access_admin_dashboard(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $response = $this->actingAs($customer)->get('/admin/dashboard');

        $response->assertStatus(404);
    }

    public function test_guest_cannot_access_admin_dashboard(): void
    {
        $response = $this->get('/admin/dashboard');

        $response->assertStatus(404);
    }

    public function test_admin_can_view_dedicated_admin_login(): void
    {
        $response = $this->get('/admin/login');

        $response->assertStatus(200);
        $response->assertViewIs('admin.auth.login');
    }

    public function test_admin_login_at_dedicated_console_redirects_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@shoppingstreets.eg',
            'password_hash' => Hash::make('AdminSecret123!'),
        ]);
        $admin->assignRole('admin');

        $response = $this->post('/admin/login', [
            'identifier' => 'admin@shoppingstreets.eg',
            'password' => 'AdminSecret123!',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_customer_login_redirects_to_customer_dashboard(): void
    {
        $customer = User::factory()->create([
            'email' => 'customer@shoppingstreets.eg',
            'password_hash' => Hash::make('CustomerSecret123!'),
        ]);
        $customer->assignRole('customer');

        $response = $this->post('/login', [
            'identifier' => 'customer@shoppingstreets.eg',
            'password' => 'CustomerSecret123!',
        ]);

        $response->assertRedirect('/customer/dashboard');
        $this->assertAuthenticatedAs($customer);
    }

    public function test_admin_dashboard_renders_in_arabic_with_rtl(): void
    {
        $admin = User::factory()->create([
            'name' => 'Market Admin',
        ]);
        $admin->assignRole('admin');

        $response = $this->actingAs($admin)->get('/ar/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('dir="rtl"', false);
        $response->assertSee('lang="ar"', false);
        $response->assertSee('rtl.css');
        $response->assertSee('شعبياتي');
        $response->assertSee('لوحة التحكم الرئيسية');
        $response->assertSee('إدارة الطلبات');
        $response->assertSee('الكتالوج والتجار');
        $response->assertSee('المدفوعات والاسترداد');
        $response->assertSee('أحدث الطلبات والتوزيع');
    }

    public function test_admin_dashboard_renders_in_english_with_ltr(): void
    {
        $admin = User::factory()->create([
            'name' => 'Market Admin',
        ]);
        $admin->assignRole('admin');

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('dir="ltr"', false);
        $response->assertSee('lang="en"', false);
        $response->assertSee('Shaabyati');
        $response->assertSee('Dashboard');
        $response->assertSee('Orders');
        $response->assertSee('Recent Orders');
    }

    public function test_admin_dashboard_contains_language_switcher_links(): void
    {
        $admin = User::factory()->create([
            'name' => 'Market Admin',
        ]);
        $admin->assignRole('admin');

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('id="lang-switch-btn"', false);
        $response->assertSee('/ar/admin/dashboard');
    }

    public function test_dashboard_gateway_redirects_customer_to_customer_dashboard(): void
    {
        $user = User::factory()->create();
        $user->assignRole('customer');

        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertRedirect('/customer/dashboard');

        $responseAr = $this->actingAs($user)->get('/ar/dashboard');
        $responseAr->assertRedirect('/ar/customer/dashboard');
    }

    public function test_user_dashboard_supports_arabic_and_english_localization(): void
    {
        $user = User::factory()->create();
        $user->assignRole('customer');

        $responseEn = $this->actingAs($user)->get('/customer/dashboard');
        $responseEn->assertStatus(200);
        $responseEn->assertSee('dir="ltr"', false);
        $responseEn->assertSee('Account Overview');

        $responseAr = $this->actingAs($user)->get('/ar/customer/dashboard');
        $responseAr->assertStatus(200);
        $responseAr->assertSee('dir="rtl"', false);
    }

    public function test_admin_login_page_displays_error_banner_for_invalid_credentials(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.fail@shoppingstreets.eg',
            'password_hash' => Hash::make('AdminSecret123!'),
        ]);
        $admin->assignRole('admin');

        $response = $this->from('/admin/login')->followingRedirects()->post('/admin/login', [
            'identifier' => 'admin.fail@shoppingstreets.eg',
            'password' => 'WrongPassword',
        ]);

        $response->assertOk();
        $response->assertSee('id="admin-error-alert"', false);
        $response->assertSee('These credentials do not match our records.');
        $response->assertSee('border-rose-500/70', false);
        $this->assertGuest();
    }

    public function test_admin_login_page_displays_error_banner_for_non_admin_user(): void
    {
        $customer = User::factory()->create([
            'email' => 'customer.denied@shoppingstreets.eg',
            'password_hash' => Hash::make('CustomerPass123!'),
        ]);
        $customer->assignRole('customer');

        $response = $this->from('/admin/login')->followingRedirects()->post('/admin/login', [
            'identifier' => 'customer.denied@shoppingstreets.eg',
            'password' => 'CustomerPass123!',
        ]);

        $response->assertOk();
        $response->assertSee('id="admin-error-alert"', false);
        $response->assertSee('These credentials do not match our records.');
        $this->assertGuest();
    }

    public function test_admin_login_page_displays_arabic_error_banner_for_invalid_credentials(): void
    {
        $response = $this->from('/ar/admin/login')->followingRedirects()->post('/ar/admin/login', [
            'identifier' => 'missing.admin@shoppingstreets.eg',
            'password' => 'WrongPassword',
        ]);

        $response->assertOk();
        $response->assertSee('id="admin-error-alert"', false);
        $response->assertSee('بيانات الاعتماد هذه غير متطابقة مع سجلاتنا.');
        $this->assertGuest();
    }

    public function test_admin_login_page_displays_session_error_message(): void
    {
        $response = $this->withSession([
            'error' => 'Admin session expired.',
        ])->get('/admin/login');

        $response->assertOk();
        $response->assertSee('id="admin-error-alert"', false);
        $response->assertSee('Admin session expired.');
    }

    public function test_admin_can_login_with_remember_checkbox_on_string(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.remember@shoppingstreets.eg',
            'password_hash' => Hash::make('AdminRemember123!'),
            'remember_token' => null,
        ]);
        $admin->assignRole('admin');

        $response = $this->post('/admin/login', [
            'identifier' => 'admin.remember@shoppingstreets.eg',
            'password' => 'AdminRemember123!',
            'remember' => 'on',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin);
        $this->assertNotNull($admin->fresh()->remember_token);
    }
}
