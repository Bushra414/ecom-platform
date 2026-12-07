<?php

namespace Tests\Feature\Api;

use App\Models\OtpVerification;
use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Identity\Models\UserDevice;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Models\Market;
use App\Notifications\CustomerAccountDeletedOrderCancelled;
use App\Notifications\ResetPasswordOtpNotification;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccountDeletionAndPasswordResetApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
        $this->seed(CategoryAndBrandSeeder::class);
        $this->seed(StoreTypeAndCategoryAttributeSeeder::class);
    }

    public function test_unauthenticated_user_cannot_delete_account(): void
    {
        $this->deleteJson('/api/v1/me', [
            'confirmation' => 'DELETE',
        ])->assertStatus(401);
    }

    public function test_account_deletion_requires_valid_password_and_confirmation_phrase(): void
    {
        $customer = User::factory()->create([
            'password_hash' => Hash::make('Secret123!'),
        ]);
        $customer->assignRole('customer');
        Sanctum::actingAs($customer);

        $this->deleteJson('/api/v1/me', [
            'current_password' => 'WrongPassword',
            'confirmation' => 'NOPE',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['current_password', 'confirmation']);
    }

    public function test_customer_account_deletion_deletes_active_orders_restores_stock_and_notifies_merchant(): void
    {
        Notification::fake();

        $merchantOwner = User::factory()->create();
        $merchantOwner->assignRole('merchant');

        $merchant = app(CreateMerchant::class)->execute($merchantOwner, new CreateMerchantData(
            displayName: 'Abdel Aziz Tech',
            legalName: 'Abdel Aziz Tech LLC',
            businessType: BusinessType::Retail,
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved->value]);

        $market = Market::firstOrFail();
        $gov = Governorate::firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'متجر عبد العزيز',
            nameEn: 'Abdel Aziz Store',
            governorateId: $gov->id,
            contactPhone: '01011112222',
        ));
        $store->update([
            'status' => StoreStatus::Active->value,
            'verification_status' => StoreVerificationStatus::Verified->value,
        ]);

        $category = Category::firstOrFail();
        $product = Product::create([
            'name_ar' => 'هاتف تجريبي',
            'name_en' => 'Test Phone',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'SKU-'.Str::random(6),
            'status' => 'active',
        ]);
        $listing = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => 10000,
            'stock_quantity' => 5,
            'condition' => 'new',
            'status' => ListingStatus::Active->value,
            'visibility' => ListingVisibility::Public,
        ]);

        $customer = User::factory()->create([
            'password_hash' => Hash::make('Secret123!'),
        ]);
        $customer->assignRole('customer');
        $customer->createToken('mobile-device');
        UserDevice::create([
            'user_id' => $customer->id,
            'token' => 'fcm-token-123',
            'platform' => 'android',
        ]);

        $order = Order::create([
            'public_id' => (string) Str::ulid(),
            'order_number' => 'ORD-DEL-1001',
            'customer_id' => $customer->id,
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'cash_on_delivery',
            'subtotal' => 20000,
            'shipping_fee' => 50,
            'discount_amount' => 0,
            'total_amount' => 20050,
        ]);

        $suborder = Suborder::create([
            'public_id' => (string) Str::ulid(),
            'order_id' => $order->id,
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'suborder_number' => 'SUB-DEL-1001',
            'status' => 'pending',
            'fulfillment_type' => 'courier_delivery',
            'subtotal' => 20000,
            'shipping_fee' => 50,
            'total_amount' => 20050,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'suborder_id' => $suborder->id,
            'listing_id' => $listing->id,
            'product_variant_id' => $variant->id,
            'product_name_ar' => 'هاتف تجريبي',
            'product_name_en' => 'Test Phone',
            'unit_price' => 10000,
            'quantity' => 2,
            'total_price' => 20000,
        ]);

        Sanctum::actingAs($customer);

        $this->deleteJson('/api/v1/me', [
            'current_password' => 'Secret123!',
            'confirmation' => 'DELETE',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.deleted', true);

        $this->assertDatabaseMissing('users', ['id' => $customer->id]);
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
        $this->assertDatabaseMissing('user_devices', ['user_id' => $customer->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $customer->id]);

        $this->assertSame(7, $listing->fresh()->stock_quantity);

        Notification::assertSentTo($merchantOwner, CustomerAccountDeletedOrderCancelled::class);
    }

    public function test_social_user_without_password_can_delete_account_with_confirmation_phrase(): void
    {
        $customer = User::factory()->create([
            'password_hash' => null,
            'google_id' => 'google-12345',
        ]);
        $customer->assignRole('customer');
        Sanctum::actingAs($customer);

        $this->deleteJson('/api/v1/me', [
            'confirmation' => 'حذف',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.deleted', true);

        $this->assertDatabaseMissing('users', ['id' => $customer->id]);
    }

    public function test_forgot_password_returns_generic_200_for_unknown_identifier(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/forgot-password', [
            'identifier' => 'nobody@example.com',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.sent', true)
            ->assertJsonMissingPath('data.debug_code');

        Notification::assertNothingSent();
    }

    public function test_full_email_password_recovery_flow_resets_password_and_revokes_tokens(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'recover@example.com',
            'password_hash' => Hash::make('OldPassword123!'),
        ]);
        $user->assignRole('customer');
        $user->createToken('old-device');

        // Step 1: Request reset code
        $forgotResponse = $this->postJson('/api/v1/auth/forgot-password', [
            'identifier' => 'recover@example.com',
        ])->assertStatus(200);

        $code = $forgotResponse->json('data.debug_code');
        $this->assertNotEmpty($code);
        Notification::assertSentTo($user, ResetPasswordOtpNotification::class);

        // Step 2: Wrong code fails
        $this->postJson('/api/v1/auth/verify-reset-code', [
            'identifier' => 'recover@example.com',
            'code' => '000000',
        ])->assertStatus(422);

        // Step 2b: Valid code returns reset_token
        $verifyResponse = $this->postJson('/api/v1/auth/verify-reset-code', [
            'identifier' => 'recover@example.com',
            'code' => $code,
        ])->assertStatus(200);

        $resetToken = $verifyResponse->json('data.reset_token');
        $this->assertNotEmpty($resetToken);

        // Step 3: Reset password
        $this->postJson('/api/v1/auth/reset-password', [
            'identifier' => 'recover@example.com',
            'reset_token' => $resetToken,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.reset', true);

        $this->assertTrue(Hash::check('NewPassword123!', (string) $user->fresh()->password_hash));
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);

        // Can log in with new password
        $this->postJson('/api/v1/auth/login', [
            'identifier' => 'recover@example.com',
            'password' => 'NewPassword123!',
        ])->assertStatus(200);
    }

    public function test_phone_password_recovery_flow_normalizes_egyptian_phone(): void
    {
        $user = User::factory()->create([
            'phone' => '+201012345678',
            'password_hash' => Hash::make('OldPassword123!'),
        ]);
        $user->assignRole('customer');

        $forgotResponse = $this->postJson('/api/v1/auth/forgot-password', [
            'identifier' => '01012345678',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.channel', 'phone');

        $code = $forgotResponse->json('data.debug_code');
        $this->assertSame(1, OtpVerification::where('user_id', $user->id)->where('type', 'phone')->count());

        $verifyResponse = $this->postJson('/api/v1/auth/verify-reset-code', [
            'identifier' => '01012345678',
            'code' => $code,
        ])->assertStatus(200);

        $this->postJson('/api/v1/auth/reset-password', [
            'identifier' => '01012345678',
            'reset_token' => $verifyResponse->json('data.reset_token'),
            'password' => 'PhoneReset123!',
            'password_confirmation' => 'PhoneReset123!',
        ])->assertStatus(200);

        $this->assertTrue(Hash::check('PhoneReset123!', (string) $user->fresh()->password_hash));
    }

    public function test_expired_reset_token_is_rejected(): void
    {
        $user = User::factory()->create([
            'email' => 'expired@example.com',
        ]);

        DB::table('password_reset_tokens')->insert([
            'email' => 'expired@example.com',
            'token' => Hash::make('expired-token-value'),
            'created_at' => now()->subMinutes(20),
        ]);

        $this->postJson('/api/v1/auth/reset-password', [
            'identifier' => 'expired@example.com',
            'reset_token' => 'expired-token-value',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertStatus(422);
    }
}
