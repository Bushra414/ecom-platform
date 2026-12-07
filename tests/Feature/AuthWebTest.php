<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_login_screen_can_be_rendered_in_english(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertViewIs('auth.login');
        $response->assertSee('dir="ltr"', false);
        $response->assertSee('lang="en"', false);
        $response->assertSee('Shaabyati');
        $response->assertSee('Sign In');
        $response->assertSee('Email or Phone Number');
        $response->assertSee('Password');
        $response->assertSee('Remember me');
    }

    public function test_login_screen_can_be_rendered_in_arabic_with_rtl(): void
    {
        $response = $this->get('/ar/login');

        $response->assertStatus(200);
        $response->assertViewIs('auth.login');
        $response->assertSee('dir="rtl"', false);
        $response->assertSee('lang="ar"', false);
        $response->assertSee('rtl.css');
        $response->assertSee('شعبياتي');
        $response->assertSee('تسجيل الدخول');
        $response->assertSee('البريد الإلكتروني أو رقم الهاتف');
        $response->assertSee('كلمة المرور');
        $response->assertSee('تذكر تسجيل الدخول');
    }

    public function test_login_screen_contains_language_switcher(): void
    {
        $responseEn = $this->get('/login');
        $responseEn->assertStatus(200);
        $responseEn->assertSee('lang-switcher-pill');
        $responseEn->assertSee('/ar/login');

        $responseAr = $this->get('/ar/login');
        $responseAr->assertStatus(200);
        $responseAr->assertSee('lang-switcher-pill');
        $responseAr->assertSee('/login');
    }

    public function test_register_screen_can_be_rendered_in_english(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertViewIs('auth.register');
        $response->assertSee('dir="ltr"', false);
        $response->assertSee('lang="en"', false);
        $response->assertSee('Join Shaabyati');
        $response->assertSee('Full Name');
        $response->assertSee('Email Address');
        $response->assertSee('Phone Number');
    }

    public function test_register_screen_can_be_rendered_in_arabic_with_rtl(): void
    {
        $response = $this->get('/ar/register');

        $response->assertStatus(200);
        $response->assertViewIs('auth.register');
        $response->assertSee('dir="rtl"', false);
        $response->assertSee('lang="ar"', false);
        $response->assertSee('rtl.css');
        $response->assertSee('انضم إلى شعبياتي');
        $response->assertSee('الاسم بالكامل');
        $response->assertSee('البريد الإلكتروني');
        $response->assertSee('رقم الهاتف');
    }

    public function test_user_can_login_via_web_session(): void
    {
        $user = User::factory()->create([
            'email' => 'webuser@shoppingstreets.eg',
            'password_hash' => Hash::make('WebPass123!'),
        ]);

        $response = $this->post('/login', [
            'identifier' => 'webuser@shoppingstreets.eg',
            'password' => 'WebPass123!',
        ]);

        $response->assertRedirect('/customer/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_login_via_arabic_web_session(): void
    {
        $user = User::factory()->create([
            'email' => 'aruser@shoppingstreets.eg',
            'password_hash' => Hash::make('ArPass123!'),
        ]);

        $response = $this->post('/ar/login', [
            'identifier' => 'aruser@shoppingstreets.eg',
            'password' => 'ArPass123!',
        ]);

        $response->assertRedirect('/ar/customer/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_super_admin_login_redirects_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'superadmin@shoppingstreets.eg',
            'password_hash' => Hash::make('AdminPass123!'),
        ]);
        $admin->assignRole('super_admin');

        $response = $this->post('/login', [
            'identifier' => 'superadmin@shoppingstreets.eg',
            'password' => 'AdminPass123!',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_merchant_login_redirects_to_merchant_dashboard(): void
    {
        $merchant = User::factory()->create([
            'email' => 'merchant@shoppingstreets.eg',
            'password_hash' => Hash::make('MerchantPass123!'),
        ]);
        $merchant->assignRole('merchant');

        $response = $this->post('/login', [
            'identifier' => 'merchant@shoppingstreets.eg',
            'password' => 'MerchantPass123!',
        ]);

        $response->assertRedirect('/merchant/dashboard');
        $this->assertAuthenticatedAs($merchant);
    }

    public function test_user_can_register_via_web_session(): void
    {
        $response = $this->post('/register', [
            'name' => 'Web Customer',
            'email' => 'newweb@shoppingstreets.eg',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $response->assertRedirect('/customer/dashboard');

        $this->assertDatabaseHas('users', [
            'email' => 'newweb@shoppingstreets.eg',
        ]);

        $this->assertAuthenticated();
    }

    public function test_customer_registration_persists_multi_channel_notification_preferences(): void
    {
        $response = $this->post('/register', [
            'name' => 'Notification Customer',
            'email' => 'notif.customer@shoppingstreets.eg',
            'phone' => '+201055443322',
            'password' => 'SafePass123!',
            'password_confirmation' => 'SafePass123!',
            'in_app_orders' => '1',
            'sms_delivery' => '1',
            'in_app_deals' => '1',
        ]);

        $response->assertRedirect('/customer/dashboard');

        $user = User::where('email', 'notif.customer@shoppingstreets.eg')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->getPreference('notifications.in_app_orders'));
        $this->assertTrue($user->getPreference('notifications.sms_delivery'));
        $this->assertTrue($user->getPreference('notifications.in_app_deals'));
    }

    public function test_customer_registration_uses_default_notifications_when_omitted(): void
    {
        $response = $this->post('/register', [
            'name' => 'Default Notif Customer',
            'email' => 'default.notif@shoppingstreets.eg',
            'phone' => '+201099881122',
            'password' => 'SafePass123!',
            'password_confirmation' => 'SafePass123!',
        ]);

        $response->assertRedirect('/customer/dashboard');

        $user = User::where('email', 'default.notif@shoppingstreets.eg')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->getPreference('notifications.in_app_orders'));
        $this->assertTrue($user->getPreference('notifications.sms_delivery'));
        $this->assertFalse($user->getPreference('notifications.in_app_deals'));
    }

    public function test_merchant_register_screen_can_be_rendered(): void
    {
        $response = $this->get('/merchant/register');

        $response->assertStatus(200);
        $response->assertViewIs('auth.register');
        $response->assertSee('reg-portal-btn-merchant');
        $response->assertSee('container active', false);
    }

    public function test_user_can_register_as_merchant_via_web_session_and_redirects_to_onboarding(): void
    {
        $response = $this->post('/register', [
            'name' => 'Kareem Merchant',
            'email' => 'kareem.merchant@shoppingstreets.eg',
            'phone' => '+201099887766',
            'password' => 'MerchantSecret123!',
            'password_confirmation' => 'MerchantSecret123!',
            'role' => 'merchant',
            'is_merchant' => '1',
        ]);

        $response->assertRedirect('/merchant/onboarding');

        $user = User::where('email', 'kareem.merchant@shoppingstreets.eg')->firstOrFail();
        $this->assertTrue($user->hasRole('merchant'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_register_with_first_and_last_name(): void
    {
        $response = $this->post('/register', [
            'first-name' => 'Fletcher',
            'last-name' => 'Smith',
            'email' => 'fletcher@shoppingstreets.eg',
            'password' => 'FletcherPass123!',
        ]);

        $response->assertRedirect('/customer/dashboard');

        $this->assertDatabaseHas('users', [
            'first_name' => 'Fletcher',
            'last_name' => 'Smith',
            'email' => 'fletcher@shoppingstreets.eg',
        ]);

        $this->assertAuthenticated();
    }

    public function test_user_can_logout_via_web_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);
        $this->assertAuthenticated();

        $response = $this->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_unauthenticated_user_cannot_access_dashboard(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_dashboard_gateway_redirects_to_customer_dashboard(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertRedirect('/customer/dashboard');
    }

    public function test_customer_can_render_customer_dashboard(): void
    {
        $user = User::factory()->create();
        $user->assignRole('customer');

        $response = $this->actingAs($user)->get('/customer/dashboard');

        $response->assertStatus(200);
        $response->assertViewIs('customer.dashboard');
        $response->assertSee($user->name);
    }

    public function test_login_page_displays_error_banner_for_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'badlogin@shoppingstreets.eg',
            'password_hash' => Hash::make('CorrectPass123!'),
        ]);

        $response = $this->from('/login')->followingRedirects()->post('/login', [
            'identifier' => 'badlogin@shoppingstreets.eg',
            'password' => 'WrongPassword',
        ]);

        $response->assertOk();
        $response->assertSee('id="signin-error-alert"', false);
        $response->assertSee('These credentials do not match our records.');
        $response->assertDontSee('id="register-error-alert"', false);
        $this->assertGuest();
    }

    public function test_login_page_displays_arabic_error_banner_for_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'arbadlogin@shoppingstreets.eg',
            'password_hash' => Hash::make('CorrectPass123!'),
        ]);

        $response = $this->from('/ar/login')->followingRedirects()->post('/ar/login', [
            'identifier' => 'arbadlogin@shoppingstreets.eg',
            'password' => 'WrongPassword',
        ]);

        $response->assertOk();
        $response->assertSee('id="signin-error-alert"', false);
        $response->assertSee('بيانات الاعتماد هذه غير متطابقة مع سجلاتنا.');
        $this->assertGuest();
    }

    public function test_login_page_displays_error_banner_for_suspended_account(): void
    {
        User::factory()->create([
            'email' => 'suspended@shoppingstreets.eg',
            'password_hash' => Hash::make('CorrectPass123!'),
            'status' => 'suspended',
        ]);

        $response = $this->from('/login')->followingRedirects()->post('/login', [
            'identifier' => 'suspended@shoppingstreets.eg',
            'password' => 'CorrectPass123!',
        ]);

        $response->assertOk();
        $response->assertSee('id="signin-error-alert"', false);
        $response->assertSee('This account is currently suspended or inactive.');
        $this->assertGuest();
    }

    public function test_login_page_displays_escaped_session_error_message(): void
    {
        $response = $this->withSession([
            'error' => '<script>alert("xss")</script> Session expired',
        ])->get('/login');

        $response->assertOk();
        $response->assertSee('id="signin-error-alert"', false);
        $response->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt; Session expired', false);
        $response->assertDontSee('<script>alert("xss")</script>', false);
        $response->assertDontSee('id="register-error-alert"', false);
    }

    public function test_login_page_displays_error_summary_list_when_multiple_validation_errors_occur(): void
    {
        $response = $this->from('/login')->followingRedirects()->post('/login', []);

        $response->assertOk();
        $response->assertSee('id="signin-error-alert"', false);
        $response->assertSee('Please fix the following errors:');
        $this->assertGuest();
    }

    public function test_register_validation_error_displays_in_register_panel_without_signin_alert(): void
    {
        $response = $this->from('/register')->followingRedirects()->post('/register', [
            '_panel' => 'register',
            'name' => 'Test User',
            'email' => 'not-an-email',
            'password' => 'short',
        ]);

        $response->assertOk();
        $response->assertSee('id="register-error-alert"', false);
        $response->assertDontSee('id="signin-error-alert"', false);
        $this->assertGuest();
    }

    public function test_user_can_login_with_remember_checkbox_on_string(): void
    {
        $user = User::factory()->create([
            'email' => 'remember.on@shoppingstreets.eg',
            'password_hash' => Hash::make('RememberPass123!'),
            'remember_token' => null,
        ]);

        $response = $this->post('/login', [
            'identifier' => 'remember.on@shoppingstreets.eg',
            'password' => 'RememberPass123!',
            'remember' => 'on',
        ]);

        $response->assertRedirect('/customer/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_login_rejects_non_boolean_remember_value(): void
    {
        User::factory()->create([
            'email' => 'remember.bad@shoppingstreets.eg',
            'password_hash' => Hash::make('RememberPass123!'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'identifier' => 'remember.bad@shoppingstreets.eg',
            'password' => 'RememberPass123!',
            'remember' => 'not-a-boolean',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('remember');
        $this->assertGuest();
    }
}
