<?php

namespace Tests\Feature\Customer;

use App\Models\User;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
    }

    public function test_customer_settings_is_protected_by_auth(): void
    {
        $response = $this->get(route('customer.settings.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_customer_can_view_settings_page_in_both_locales(): void
    {
        $customer = User::factory()->create([
            'name' => 'Ahmed Mahmoud',
            'phone' => '+201012345678',
        ]);
        $customer->assignRole('customer');

        // English route
        $responseEn = $this->actingAs($customer)->get(route('customer.settings.index'));
        $responseEn->assertOk();
        $responseEn->assertSee('Account Settings');
        $responseEn->assertSee('Ahmed Mahmoud');
        $responseEn->assertSee('Personal Information & Verification');
        $responseEn->assertSee('Security & Authentication');
        $responseEn->assertSee('Delete Account');
        // Commercial preferences and multi-channel notifications removed
        $responseEn->assertDontSee('Commercial District & Shopping Preferences');
        $responseEn->assertDontSee('Multi-Channel Notification Controls');

        // Arabic route
        $responseAr = $this->actingAs($customer)->get(route('ar.customer.settings.index'));
        $responseAr->assertOk();
        $responseAr->assertSee('إعدادات الحساب');
        $responseAr->assertSee('Ahmed Mahmoud');
        $responseAr->assertSee('البيانات الشخصية وتوثيق الحساب');
        $responseAr->assertSee('الأمان وكلمة المرور');
        $responseAr->assertSee('حذف الحساب نهائياً');
        $responseAr->assertDontSee('تفضيلات الأسواق والشوارع التجارية');
        $responseAr->assertDontSee('إعدادات قنوات الإشعارات والتواصل');
    }

    public function test_customer_can_update_profile(): void
    {
        $customer = User::factory()->create([
            'name' => 'Tarek Zaki',
            'email' => 'tarek@example.com',
            'phone' => '01099887766',
        ]);
        $customer->assignRole('customer');

        $response = $this->actingAs($customer)->post(route('customer.settings.profile.update'), [
            'first_name' => 'Tarek',
            'last_name' => 'Zaki Updated',
            'email' => 'tarek.updated@example.com',
            'phone' => '01123456789',
            'current_password' => 'password',
            'national_id' => '29501011234567',
            'gender' => 'male',
            'birthdate' => '1995-01-01',
        ]);

        $response->assertSessionHas('success');

        $customer->refresh();
        $this->assertSame('Tarek Zaki Updated', $customer->name);
        $this->assertSame('tarek.updated@example.com', $customer->email);
        $this->assertSame('01123456789', $customer->phone);
        $this->assertSame('29501011234567', $customer->getPreference('national_id'));
        $this->assertSame('male', $customer->getPreference('gender'));
        $this->assertSame('1995-01-01', $customer->getPreference('birthdate'));
    }

    public function test_customer_profile_validation_rejects_invalid_phone(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $response = $this->actingAs($customer)->post(route('customer.settings.profile.update'), [
            'name' => 'Valid Name',
            'email' => 'valid@example.com',
            'phone' => '12345', // Invalid Egyptian phone number
        ]);

        $response->assertSessionHasErrors(['phone']);
    }

    public function test_customer_can_update_password_and_security(): void
    {
        $customer = User::factory()->create([
            'password_hash' => Hash::make('OldSecret123!'),
        ]);
        $customer->assignRole('customer');

        // 1. Fails with incorrect current password
        $failResponse = $this->actingAs($customer)->post(route('customer.settings.security.update'), [
            'current_password' => 'WrongPassword',
            'new_password' => 'BrandNewSecret123!',
            'new_password_confirmation' => 'BrandNewSecret123!',
        ]);
        $failResponse->assertSessionHasErrors(['current_password']);

        // 2. Succeeds with correct current password
        $successResponse = $this->actingAs($customer)->post(route('customer.settings.security.update'), [
            'current_password' => 'OldSecret123!',
            'new_password' => 'BrandNewSecret123!',
            'new_password_confirmation' => 'BrandNewSecret123!',
            'otp_login_preferred' => '1',
        ]);
        $successResponse->assertSessionHas('success');

        $customer->refresh();
        $this->assertTrue(Hash::check('BrandNewSecret123!', $customer->password_hash));
        $this->assertTrue($customer->getPreference('security.otp_login_preferred'));
    }

    public function test_customer_cannot_delete_account_with_incorrect_password(): void
    {
        $customer = User::factory()->create([
            'password_hash' => Hash::make('AccountPass123!'),
        ]);
        $customer->assignRole('customer');

        $response = $this->actingAs($customer)->post(route('customer.settings.destroy'), [
            'current_password' => 'WrongPassword!',
            'confirmation' => 'DELETE',
        ]);

        $response->assertSessionHasErrors(['current_password']);
        $this->assertDatabaseHas('users', ['id' => $customer->id]);
        $this->assertAuthenticatedAs($customer);
    }

    public function test_customer_cannot_delete_account_without_valid_confirmation_keyword(): void
    {
        $customer = User::factory()->create([
            'password_hash' => Hash::make('AccountPass123!'),
        ]);
        $customer->assignRole('customer');

        $response = $this->actingAs($customer)->post(route('customer.settings.destroy'), [
            'current_password' => 'AccountPass123!',
            'confirmation' => 'INVALID_CONFIRMATION',
        ]);

        $response->assertSessionHasErrors(['confirmation']);
        $this->assertDatabaseHas('users', ['id' => $customer->id]);
        $this->assertAuthenticatedAs($customer);
    }

    public function test_customer_can_permanently_delete_account_with_valid_credentials(): void
    {
        $customer = User::factory()->create([
            'password_hash' => Hash::make('AccountPass123!'),
        ]);
        $customer->assignRole('customer');

        $response = $this->actingAs($customer)->post(route('customer.settings.destroy'), [
            'current_password' => 'AccountPass123!',
            'confirmation' => 'DELETE',
        ]);

        $response->assertRedirect(route('store.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $customer->id]);
        $this->assertGuest();
    }

    public function test_customer_can_delete_account_with_arabic_keyword(): void
    {
        $customer = User::factory()->create([
            'password_hash' => Hash::make('ArabicAccountPass123!'),
        ]);
        $customer->assignRole('customer');

        $response = $this->actingAs($customer)->post(route('customer.settings.destroy'), [
            'current_password' => 'ArabicAccountPass123!',
            'confirmation' => 'حذف',
        ]);

        $response->assertRedirect(route('store.index'));
        $this->assertDatabaseMissing('users', ['id' => $customer->id]);
        $this->assertGuest();
    }

    public function test_customer_sidebar_is_rendered_across_customer_portal(): void
    {
        $customer = User::factory()->create([
            'name' => 'Karim Mostafa',
            'phone' => '01234567890',
        ]);
        $customer->assignRole('customer');

        // Dashboard renders sidebar
        $dashResponse = $this->actingAs($customer)->get(route('customer.dashboard'));
        $dashResponse->assertOk();
        $dashResponse->assertSee('Karim Mostafa');
        $dashResponse->assertSee('01234567890');
        $dashResponse->assertSee(route('customer.settings.index'));

        // Orders renders sidebar
        $ordersResponse = $this->actingAs($customer)->get(route('customer.orders.index'));
        $ordersResponse->assertOk();
        $ordersResponse->assertSee('Karim Mostafa');
        $ordersResponse->assertSee(route('customer.settings.index'));

        // Settings renders sidebar
        $settingsResponse = $this->actingAs($customer)->get(route('customer.settings.index'));
        $settingsResponse->assertOk();
        $settingsResponse->assertSee('Karim Mostafa');
        $settingsResponse->assertSee(route('customer.dashboard'));
    }

    public function test_passwordless_google_user_can_set_initial_password_without_current_password(): void
    {
        $customer = User::factory()->create([
            'google_id' => 'google-settings-100',
            'password_hash' => null,
        ]);
        $customer->assignRole('customer');

        $settingsView = $this->actingAs($customer)->get(route('customer.settings.index'));
        $settingsView->assertOk();
        $settingsView->assertSee('Set Account Password (optional)');

        $response = $this->actingAs($customer)->post(route('customer.settings.security.update'), [
            'new_password' => 'NewGooglePass123!',
            'new_password_confirmation' => 'NewGooglePass123!',
        ]);

        $response->assertSessionHas('success');
        $this->assertTrue(Hash::check('NewGooglePass123!', (string) $customer->fresh()->password_hash));
    }

    public function test_passwordless_google_user_can_delete_account_with_confirmation_phrase(): void
    {
        $customer = User::factory()->create([
            'google_id' => 'google-settings-200',
            'password_hash' => null,
        ]);
        $customer->assignRole('customer');

        $response = $this->actingAs($customer)->post(route('customer.settings.destroy'), [
            'confirmation' => 'DELETE',
        ]);

        $response->assertRedirect(route('store.index'));
        $this->assertDatabaseMissing('users', ['id' => $customer->id]);
        $this->assertGuest();
    }
}
