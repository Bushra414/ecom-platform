<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Identity\Events\UserRegistered;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Orders\Services\CartService;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Market;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        config()->set('services.google', [
            'client_id' => 'test-google-client-id',
            'client_secret' => 'test-google-client-secret',
            'redirect' => '/auth/google/callback',
        ]);
    }

    public function test_login_and_register_screens_render_google_auth_buttons_in_english_and_arabic(): void
    {
        $loginEn = $this->get('/login');
        $loginEn->assertOk();
        $loginEn->assertSee('Continue with Google');
        $loginEn->assertSee(route('auth.google.redirect', ['mode' => 'login']), false);

        $loginAr = $this->get('/ar/login');
        $loginAr->assertOk();
        $loginAr->assertSee('المتابعة باستخدام Google');
        $loginAr->assertSee(route('ar.auth.google.redirect', ['mode' => 'login']), false);

        $registerEn = $this->get('/register');
        $registerEn->assertOk();
        $registerEn->assertSee('Sign up with Google');
        $registerEn->assertSee(route('auth.google.redirect', ['mode' => 'register', 'role' => 'customer']));

        $registerAr = $this->get('/ar/register');
        $registerAr->assertOk();
        $registerAr->assertSee('التسجيل باستخدام Google');
        $registerAr->assertSee(route('ar.auth.google.redirect', ['mode' => 'register', 'role' => 'customer']));

        $merchantRegister = $this->get('/merchant/register');
        $merchantRegister->assertOk();
        $merchantRegister->assertSee(route('auth.google.redirect', ['mode' => 'register', 'role' => 'merchant']));
    }

    public function test_google_redirect_stores_locale_mode_and_role_in_session(): void
    {
        Socialite::fake('google');

        $response = $this->get('/ar/auth/google/redirect?mode=register&role=merchant');

        $response->assertRedirect('https://socialite.fake/google/authorize');
        $response->assertSessionHas('oauth_google_locale', 'ar');
        $response->assertSessionHas('oauth_google_mode', 'register');
        $response->assertSessionHas('oauth_google_role', 'merchant');
    }

    public function test_google_redirect_ignores_merchant_role_during_login_mode(): void
    {
        Socialite::fake('google');

        $response = $this->get('/auth/google/redirect?mode=login&role=merchant');

        $response->assertRedirect('https://socialite.fake/google/authorize');
        $response->assertSessionHas('oauth_google_locale', 'en');
        $response->assertSessionHas('oauth_google_mode', 'login');
        $response->assertSessionHas('oauth_google_role', 'customer');
    }

    public function test_new_google_user_is_redirected_to_account_type_verification(): void
    {
        Event::fake([UserRegistered::class]);

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-cust-100',
            'name' => 'Salma Hassan',
            'email' => 'Salma.Hassan@gmail.com',
            'avatar' => 'https://lh3.googleusercontent.com/a/salma-avatar',
            'email_verified' => true,
        ]));

        $response = $this->withSession([
            'oauth_google_locale' => 'ar',
            'oauth_google_mode' => 'login',
            'oauth_google_role' => 'customer',
        ])->get('/auth/google/callback');

        $response->assertRedirect('/ar/auth/google/account-type');
        $this->assertNull(User::query()->where('email', 'salma.hassan@gmail.com')->first());
        $response->assertSessionHas('oauth_google_pending_registration');

        Event::assertNotDispatched(UserRegistered::class);
    }

    public function test_new_google_user_can_view_account_type_verification_screen(): void
    {
        $response = $this->withSession([
            'oauth_google_pending_registration' => [
                'google_id' => 'google-cust-100',
                'email' => 'salma.hassan@gmail.com',
                'name' => 'Salma Hassan',
                'avatar' => 'https://lh3.googleusercontent.com/a/salma-avatar',
                'email_verified' => true,
                'locale' => 'ar',
                'suggested_role' => 'customer',
            ],
        ])->get('/ar/auth/google/account-type');

        $response->assertOk();
        $response->assertSee('Salma Hassan');
        $response->assertSee('salma.hassan@gmail.com');
        $response->assertSee('حساب متسوق');
        $response->assertSee('حساب تاجر');
    }

    public function test_new_customer_can_complete_google_registration_as_customer(): void
    {
        Event::fake([UserRegistered::class]);

        $response = $this->withSession([
            'oauth_google_pending_registration' => [
                'google_id' => 'google-cust-100',
                'email' => 'salma.hassan@gmail.com',
                'name' => 'Salma Hassan',
                'avatar' => 'https://lh3.googleusercontent.com/a/salma-avatar',
                'email_verified' => true,
                'locale' => 'ar',
                'suggested_role' => 'customer',
            ],
        ])->post('/ar/auth/google/account-type', [
            'account_type' => 'customer',
        ]);

        $response->assertRedirect('/ar/customer/dashboard');

        $user = User::query()->where('email', 'salma.hassan@gmail.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('google-cust-100', $user->google_id);
        $this->assertSame('https://lh3.googleusercontent.com/a/salma-avatar', $user->avatar);
        $this->assertSame('ar', $user->locale);
        $this->assertNull($user->password_hash);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasRole('customer'));
        $this->assertFalse($user->hasRole('merchant'));
        $this->assertTrue($user->getPreference('notifications.in_app_orders'));
        $this->assertTrue($user->getPreference('notifications.sms_delivery'));
        $this->assertFalse($user->getPreference('notifications.in_app_deals'));
        $this->assertAuthenticatedAs($user);

        Event::assertDispatched(UserRegistered::class, fn (UserRegistered $event): bool => $event->user->id === $user->id);
    }

    public function test_new_merchant_can_complete_google_registration_as_merchant(): void
    {
        Event::fake([UserRegistered::class]);

        $response = $this->withSession([
            'oauth_google_pending_registration' => [
                'google_id' => 'google-merch-200',
                'name' => 'Tamer Electronics',
                'email' => 'tamer.shop@gmail.com',
                'avatar' => 'https://lh3.googleusercontent.com/a/tamer-avatar',
                'email_verified' => true,
                'locale' => 'en',
                'suggested_role' => 'merchant',
            ],
        ])->post('/auth/google/account-type', [
            'account_type' => 'merchant',
        ]);

        $response->assertRedirect('/merchant/onboarding');

        $user = User::query()->where('email', 'tamer.shop@gmail.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('en', $user->locale);
        $this->assertTrue($user->hasRole('customer'));
        $this->assertTrue($user->hasRole('merchant'));
        $this->assertAuthenticatedAs($user);

        Event::assertDispatched(UserRegistered::class, fn (UserRegistered $event): bool => $event->user->id === $user->id);
    }

    public function test_account_type_verification_redirects_to_login_if_session_expired(): void
    {
        $response = $this->get('/auth/google/account-type');
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('google');
    }

    public function test_cancel_google_registration_clears_session_and_redirects_to_login(): void
    {
        $response = $this->withSession([
            'oauth_google_pending_registration' => [
                'google_id' => 'google-cancel-300',
                'email' => 'cancel@gmail.com',
            ],
        ])->get('/auth/google/cancel');

        $response->assertRedirect('/login');
        $response->assertSessionMissing('oauth_google_pending_registration');
    }

    public function test_existing_merchant_with_matching_email_is_linked_and_redirects_to_merchant_dashboard(): void
    {
        $merchant = User::factory()->unverified()->create([
            'email' => 'existing.merchant@gmail.com',
            'google_id' => null,
        ]);
        $merchant->assignRole(['customer', 'merchant']);

        Event::fake([UserRegistered::class]);

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-existing-300',
            'name' => 'Existing Merchant',
            'email' => 'existing.merchant@gmail.com',
            'avatar' => 'https://lh3.googleusercontent.com/a/merchant-avatar',
            'email_verified' => true,
        ]));

        $response = $this->withSession([
            'oauth_google_locale' => 'en',
            'oauth_google_mode' => 'login',
            'oauth_google_role' => 'customer',
        ])->get('/auth/google/callback');

        $response->assertRedirect('/merchant/dashboard');

        $merchant->refresh();
        $this->assertSame('google-existing-300', $merchant->google_id);
        $this->assertSame('https://lh3.googleusercontent.com/a/merchant-avatar', $merchant->avatar);
        $this->assertNotNull($merchant->email_verified_at);
        $this->assertAuthenticatedAs($merchant);

        Event::assertNotDispatched(UserRegistered::class);
    }

    public function test_existing_customer_signing_in_via_merchant_register_toggle_keeps_existing_roles(): void
    {
        $customer = User::factory()->create([
            'email' => 'shopper.only@gmail.com',
            'google_id' => null,
        ]);
        $customer->assignRole('customer');

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-cust-only-350',
            'name' => 'Shopper Only',
            'email' => 'shopper.only@gmail.com',
            'email_verified' => true,
        ]));

        $response = $this->withSession([
            'oauth_google_locale' => 'en',
            'oauth_google_mode' => 'register',
            'oauth_google_role' => 'merchant',
        ])->get('/auth/google/callback');

        $response->assertRedirect('/customer/dashboard');
        $this->assertFalse($customer->fresh()->hasRole('merchant'));
        $this->assertAuthenticatedAs($customer);
    }

    public function test_google_login_merges_guest_cart_and_honors_intended_url(): void
    {
        $this->seed(GeographyAndMarketSeeder::class);
        $this->seed(CategoryAndBrandSeeder::class);
        $this->seed(StoreTypeAndCategoryAttributeSeeder::class);

        $owner = User::factory()->create();
        $owner->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($owner, new CreateMerchantData(
            displayName: 'Cairo Tech',
            legalName: 'Cairo Tech LLC',
            businessType: BusinessType::Retail,
        ));

        $market = Market::query()->where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'فرع البستان',
            nameEn: 'Bostan Branch',
            addressText: 'Bostan Mall',
        ));
        $store->update([
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);

        $category = Category::query()->where('slug', 'mobile-phones')->firstOrFail();
        $product = Product::create([
            'name_ar' => 'هاتف ذكي',
            'name_en' => 'Smartphone X',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'PHONE-X-GOOGLE',
            'status' => 'active',
        ]);
        $listing = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => 4500.00,
            'stock_quantity' => 5,
            'condition' => 'new',
            'status' => 'active',
            'visibility' => ListingVisibility::Public,
        ]);

        $this->post(route('cart.items.store'), [
            'listing_id' => $listing->public_id,
            'quantity' => 2,
        ])->assertRedirect();

        $customer = User::factory()->create([
            'email' => 'cart.buyer@gmail.com',
        ]);
        $customer->assignRole('customer');

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-cart-400',
            'name' => 'Cart Buyer',
            'email' => 'cart.buyer@gmail.com',
            'email_verified' => true,
        ]));

        $response = $this->withSession([
            'oauth_google_locale' => 'en',
            'oauth_google_mode' => 'login',
            'oauth_google_role' => 'customer',
            'url.intended' => route('checkout.index'),
        ])->get('/auth/google/callback');

        $response->assertRedirect(route('checkout.index'));
        $userCart = app(CartService::class)->resolveCart($customer);
        $this->assertSame(2, (int) $userCart->items()->sum('quantity'));
        $this->assertDatabaseMissing('carts', ['user_id' => null]);
    }

    public function test_admin_and_super_admin_accounts_are_blocked_from_google_oauth(): void
    {
        $admin = User::factory()->create([
            'email' => 'ops.admin@gmail.com',
            'google_id' => null,
        ]);
        $admin->assignRole('super_admin');

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-admin-500',
            'name' => 'Ops Admin',
            'email' => 'ops.admin@gmail.com',
            'email_verified' => true,
        ]));

        $response = $this->withSession([
            'oauth_google_locale' => 'en',
            'oauth_google_mode' => 'login',
            'oauth_google_role' => 'customer',
        ])->get('/auth/google/callback');

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('google');
        $this->assertNull($admin->fresh()->google_id);
        $this->assertGuest();
    }

    public function test_suspended_user_cannot_authenticate_with_google(): void
    {
        User::factory()->create([
            'email' => 'suspended.user@gmail.com',
            'google_id' => 'google-suspended-600',
            'status' => 'suspended',
        ]);

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-suspended-600',
            'name' => 'Suspended User',
            'email' => 'suspended.user@gmail.com',
            'email_verified' => true,
        ]));

        $response = $this->withSession([
            'oauth_google_locale' => 'en',
            'oauth_google_mode' => 'login',
            'oauth_google_role' => 'customer',
        ])->get('/auth/google/callback');

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_conflicting_google_id_for_existing_email_is_rejected(): void
    {
        $user = User::factory()->create([
            'email' => 'linked.user@gmail.com',
            'google_id' => 'original-google-id',
        ]);
        $user->assignRole('customer');

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'different-google-id',
            'name' => 'Linked User',
            'email' => 'linked.user@gmail.com',
            'email_verified' => true,
        ]));

        $response = $this->withSession([
            'oauth_google_locale' => 'en',
            'oauth_google_mode' => 'login',
            'oauth_google_role' => 'customer',
        ])->get('/auth/google/callback');

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('google');
        $this->assertSame('original-google-id', $user->fresh()->google_id);
        $this->assertGuest();
    }

    public function test_unverified_google_email_is_rejected(): void
    {
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-unverified-700',
            'name' => 'Unverified User',
            'email' => 'unverified.google@gmail.com',
            'email_verified' => false,
        ]));

        $response = $this->withSession([
            'oauth_google_locale' => 'en',
            'oauth_google_mode' => 'register',
            'oauth_google_role' => 'customer',
        ])->get('/auth/google/callback');

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('google');
        $this->assertDatabaseMissing('users', ['email' => 'unverified.google@gmail.com']);
        $this->assertGuest();
    }

    public function test_cancelled_google_callback_redirects_to_originating_merchant_register_in_arabic(): void
    {
        $response = $this->withSession([
            'oauth_google_locale' => 'ar',
            'oauth_google_mode' => 'register',
            'oauth_google_role' => 'merchant',
        ])->get('/auth/google/callback?error=access_denied');

        $response->assertRedirect('/ar/merchant/register');
        $response->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_invalid_state_exception_redirects_back_to_login_with_error(): void
    {
        Socialite::fake('google', static function (): never {
            throw new InvalidStateException('Invalid OAuth state.');
        });

        $response = $this->withSession([
            'oauth_google_locale' => 'en',
            'oauth_google_mode' => 'login',
            'oauth_google_role' => 'customer',
        ])->get('/auth/google/callback');

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_passwordless_google_user_cannot_authenticate_via_password_form(): void
    {
        $googleUser = User::factory()->create([
            'email' => 'nopass.google@gmail.com',
            'google_id' => 'google-nopass-800',
            'password_hash' => null,
        ]);
        $googleUser->assignRole('customer');

        $response = $this->post('/login', [
            'identifier' => 'nopass.google@gmail.com',
            'password' => '',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();

        $wrongPassResponse = $this->post('/login', [
            'identifier' => 'nopass.google@gmail.com',
            'password' => 'AnyPassword123!',
        ]);

        $wrongPassResponse->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_google_redirect_fails_gracefully_when_credentials_are_missing(): void
    {
        config()->set('services.google', [
            'client_id' => null,
            'client_secret' => null,
            'redirect' => '/auth/google/callback',
        ]);

        $loginResponse = $this->get('/auth/google/redirect?mode=login');
        $loginResponse->assertRedirect('/login');
        $loginResponse->assertSessionHasErrors('google');

        $merchantRegisterResponse = $this->get('/ar/auth/google/redirect?mode=register&role=merchant');
        $merchantRegisterResponse->assertRedirect('/ar/merchant/register');
        $merchantRegisterResponse->assertSessionHasErrors('google');
    }

    public function test_real_google_redirect_includes_client_id_and_absolute_callback_url(): void
    {
        $response = $this->get('/auth/google/redirect?mode=login');

        $response->assertRedirect();
        $targetUrl = (string) $response->headers->get('Location');

        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/auth?', $targetUrl);

        $query = [];
        parse_str((string) parse_url($targetUrl, PHP_URL_QUERY), $query);

        $this->assertSame('test-google-client-id', $query['client_id'] ?? null);
        $this->assertStringEndsWith('/auth/google/callback', (string) ($query['redirect_uri'] ?? ''));
        $this->assertMatchesRegularExpression('#^https?://#', (string) ($query['redirect_uri'] ?? ''));
    }
}
