<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Identity\Actions\AuthenticateWithGoogle;
use App\Modules\Identity\Data\GoogleUserData;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\MerchantStatus;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Enums\LedgerEntryType;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\RefundRequest;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\OrderFulfillmentService;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\City;
use App\Modules\Stores\Models\Governorate;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Modules\Stores\Models\StoreType;
use App\Services\ProductImageResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SecurityAndIntegrityAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'merchant', 'guard_name' => 'web']);
    }

    public function test_product_image_resolver_never_exfiltrates_local_disk_files_to_public_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        Storage::disk('local')->put('verification/secret-kyc.pdf', 'top-secret');

        $resolved = ProductImageResolver::resolve('verification/secret-kyc.pdf');

        $this->assertFalse(Storage::disk('public')->exists('verification/secret-kyc.pdf'));
        $this->assertStringContainsString('shaabyati-logo.svg', $resolved);
    }

    public function test_null_merchant_user_cannot_view_other_merchants_data_in_web_controllers(): void
    {
        $gov = Governorate::create(['code' => 'CAI', 'name_ar' => 'القاهرة', 'name_en' => 'Cairo']);
        $city = City::create(['governorate_id' => $gov->id, 'name_ar' => 'مدينة نصر', 'name_en' => 'Nasr City']);
        $market = Market::create(['city_id' => $city->id, 'slug' => 'nasr-market', 'name_ar' => 'سوق', 'name_en' => 'Nasr Market', 'status' => 'active']);
        $storeType = StoreType::create(['public_id' => (string) Str::ulid(), 'slug' => 'tech', 'name_ar' => 'تقنية', 'name_en' => 'Tech', 'is_active' => true]);

        $otherMerchant = Merchant::create([
            'public_id' => (string) Str::ulid(),
            'display_name' => 'Secret Victim Merchant',
            'business_type' => BusinessType::Retail,
            'verification_status' => VerificationStatus::Approved,
            'status' => MerchantStatus::Active,
        ]);

        $otherStore = Store::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $otherMerchant->id,
            'market_id' => $market->id,
            'store_type_id' => $storeType->id,
            'name_ar' => 'متجر سري',
            'name_en' => 'Secret Victim Store',
            'slug' => 'secret-victim-store',
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
            'visibility' => StoreVisibility::Public,
        ]);

        $newMerchantUser = User::factory()->create();
        $newMerchantUser->assignRole('merchant');

        $this->actingAs($newMerchantUser)->get('/merchant/stores')->assertStatus(200)->assertDontSee('Secret Victim Store');
        $this->actingAs($newMerchantUser)->get('/merchant/products')->assertStatus(200)->assertDontSee('Secret Victim Store');
        $this->actingAs($newMerchantUser)->get('/merchant/orders')->assertStatus(200)->assertDontSee('Secret Victim Store');
        $this->actingAs($newMerchantUser)->get('/merchant/inventory')->assertStatus(200)->assertDontSee('Secret Victim Store');
        $this->actingAs($newMerchantUser)->get('/merchant/finance')->assertStatus(200)->assertDontSee('Secret Victim Store');
    }

    public function test_merchant_cannot_self_activate_pending_listing_or_unverified_store(): void
    {
        $gov = Governorate::create(['code' => 'CAI', 'name_ar' => 'القاهرة', 'name_en' => 'Cairo']);
        $city = City::create(['governorate_id' => $gov->id, 'name_ar' => 'وسط البلد', 'name_en' => 'Downtown']);
        $market = Market::create(['city_id' => $city->id, 'slug' => 'dt-market', 'name_ar' => 'سوق', 'name_en' => 'Downtown', 'status' => 'active']);
        $storeType = StoreType::create(['public_id' => (string) Str::ulid(), 'slug' => 'tech', 'name_ar' => 'تقنية', 'name_en' => 'Tech', 'is_active' => true]);
        $cat = Category::create(['slug' => 'phones', 'name_ar' => 'هواتف', 'name_en' => 'Phones', 'is_active' => true]);

        $user = User::factory()->create();
        $user->assignRole('merchant');

        $merchant = Merchant::create([
            'public_id' => (string) Str::ulid(),
            'display_name' => 'Test Merchant',
            'business_type' => BusinessType::Retail,
            'verification_status' => VerificationStatus::Approved,
            'status' => MerchantStatus::Active,
        ]);
        $merchant->members()->create(['user_id' => $user->id, 'role' => 'owner', 'status' => 'active']);

        $unverifiedStore = Store::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'store_type_id' => $storeType->id,
            'name_ar' => 'متجر غير موثق',
            'name_en' => 'Unverified Store',
            'slug' => 'unverified-store',
            'status' => StoreStatus::Draft,
            'verification_status' => StoreVerificationStatus::Draft,
            'visibility' => StoreVisibility::Hidden,
        ]);

        $this->actingAs($user)->post("/merchant/stores/{$unverifiedStore->public_id}/activate")->assertSessionHas('error');
        $this->assertSame(StoreStatus::Draft, $unverifiedStore->fresh()->status);

        $product = Product::create([
            'public_id' => (string) Str::ulid(),
            'primary_category_id' => $cat->id,
            'name_ar' => 'منتج قيد المراجعة',
            'name_en' => 'Pending Product',
            'catalog_status' => CatalogStatus::Active,
        ]);
        $variant = ProductVariant::create(['public_id' => (string) Str::ulid(), 'product_id' => $product->id, 'status' => 'active']);
        $pendingListing = Listing::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $merchant->id,
            'store_id' => $unverifiedStore->id,
            'product_variant_id' => $variant->id,
            'price' => 500,
            'stock_quantity' => 5,
            'status' => ListingStatus::PendingReview,
            'visibility' => ListingVisibility::Hidden,
        ]);

        $this->actingAs($user)->post("/merchant/products/{$pendingListing->public_id}/toggle-status")->assertSessionHas('error');
        $this->assertSame(ListingStatus::PendingReview, $pendingListing->fresh()->status);
    }

    public function test_google_oauth_clears_unverified_password_hash_to_prevent_pre_hijacking(): void
    {
        $attackerPassword = Hash::make('AttackerPass123!');
        $victim = User::factory()->create([
            'email' => 'victim@example.com',
            'password_hash' => $attackerPassword,
            'email_verified_at' => null,
            'google_id' => null,
        ]);

        $action = app(AuthenticateWithGoogle::class);
        $action->execute(new GoogleUserData(
            googleId: 'google-12345',
            email: 'victim@example.com',
            name: 'Victim User',
            emailVerified: true,
            avatar: null,
        ));

        $victim->refresh();
        $this->assertSame('google-12345', $victim->google_id);
        $this->assertNotNull($victim->email_verified_at);
        $this->assertNull($victim->password_hash);
    }

    public function test_merchant_cancel_restores_stock_and_dispute_accept_cannot_replay_reversal(): void
    {
        $gov = Governorate::create(['code' => 'CAI', 'name_ar' => 'القاهرة', 'name_en' => 'Cairo']);
        $city = City::create(['governorate_id' => $gov->id, 'name_ar' => 'وسط البلد', 'name_en' => 'Downtown']);
        $market = Market::create(['city_id' => $city->id, 'slug' => 'dt-market-2', 'name_ar' => 'سوق', 'name_en' => 'Downtown', 'status' => 'active']);
        $storeType = StoreType::create(['public_id' => (string) Str::ulid(), 'slug' => 'tech-2', 'name_ar' => 'تقنية', 'name_en' => 'Tech', 'is_active' => true]);
        $cat = Category::create(['slug' => 'phones-2', 'name_ar' => 'هواتف', 'name_en' => 'Phones', 'is_active' => true]);

        $owner = User::factory()->create();
        $customer = User::factory()->create();
        $merchant = Merchant::create([
            'public_id' => (string) Str::ulid(),
            'display_name' => 'Order Merchant',
            'business_type' => BusinessType::Retail,
            'verification_status' => VerificationStatus::Approved,
            'status' => MerchantStatus::Active,
        ]);
        $store = Store::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'store_type_id' => $storeType->id,
            'name_ar' => 'متجر',
            'name_en' => 'Store',
            'slug' => 'order-store',
            'status' => StoreStatus::Active,
            'verification_status' => StoreVerificationStatus::Verified,
            'visibility' => StoreVisibility::Public,
        ]);

        $product = Product::create(['public_id' => (string) Str::ulid(), 'primary_category_id' => $cat->id, 'name_ar' => 'هاتف', 'name_en' => 'Phone', 'catalog_status' => CatalogStatus::Active]);
        $variant = ProductVariant::create(['public_id' => (string) Str::ulid(), 'product_id' => $product->id, 'status' => 'active']);
        $listing = Listing::create([
            'public_id' => (string) Str::ulid(),
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => 1000,
            'stock_quantity' => 5,
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
        ]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'order_number' => 'ORD-900001',
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'card',
            'subtotal' => 2000,
            'shipping_fee' => 50,
            'total_amount' => 2050,
        ]);

        $suborder = Suborder::create([
            'order_id' => $order->id,
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'suborder_number' => 'SUB-900001',
            'status' => 'pending',
            'subtotal' => 2000,
            'shipping_fee' => 50,
            'total_amount' => 2050,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'suborder_id' => $suborder->id,
            'listing_id' => $listing->id,
            'product_variant_id' => $variant->id,
            'product_name_ar' => 'هاتف',
            'product_name_en' => 'Phone',
            'unit_price' => 1000,
            'quantity' => 2,
            'total_price' => 2000,
        ]);

        $service = app(OrderFulfillmentService::class);
        $service->transitionStatus($suborder, 'cancelled', $owner);

        $this->assertSame(7, (int) $listing->fresh()->stock_quantity);

        $refund = RefundRequest::create([
            'order_id' => $order->id,
            'suborder_id' => $suborder->id,
            'customer_id' => $customer->id,
            'merchant_id' => $merchant->id,
            'reason' => 'damaged',
            'amount' => 2000,
            'status' => 'pending',
            'merchant_response' => 'pending',
        ]);

        $service->respondToDispute($refund, 'accepted');
        $this->assertSame(1, $suborder->financialLedgers()->where('entry_type', LedgerEntryType::RefundDebit)->count());

        $this->expectException(ValidationException::class);
        $service->respondToDispute($refund->fresh(), 'accepted');
    }
}
