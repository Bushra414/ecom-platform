<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Identity\Otp\Contracts\SmsProvider;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ListingVisibility;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentMethod;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MerchantPhase7ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
    }

    private function seedFixture(): array
    {
        $owner = User::factory()->create(['phone' => '+201001112233']);
        $merchant = app(CreateMerchant::class)->execute($owner, new CreateMerchantData(
            displayName: 'Delta Audio',
            legalName: 'Delta Audio LLC',
            businessType: BusinessType::Retail,
        ));
        $merchant->update(['status' => 'active']);

        $market = Market::query()->firstOrFail();
        $store = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'name_ar' => 'فرع الدلتا',
            'name_en' => 'Delta Main',
            'slug' => 'delta-main-'.uniqid(),
            'status' => StoreStatus::Active,
            'visibility' => StoreVisibility::Public,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);

        $category = Category::create([
            'name_ar' => 'صوتيات',
            'name_en' => 'Audio',
            'slug' => 'audio-'.uniqid(),
            'is_active' => true,
            'is_assignable' => true,
        ]);
        $product = Product::create([
            'primary_category_id' => $category->id,
            'name_ar' => 'مكبر صوت',
            'name_en' => 'Bluetooth Speaker',
            'catalog_status' => CatalogStatus::Active,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'option_signature' => 'Black',
            'status' => 'active',
        ]);
        $listing = Listing::create([
            'store_id' => $store->id,
            'merchant_id' => $merchant->id,
            'product_variant_id' => $variant->id,
            'price' => 800,
            'condition' => 'new',
            'stock_quantity' => 12,
            'seller_sku' => 'SPK-01',
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
        ]);

        $customer = User::factory()->create();
        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::Completed,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'subtotal' => 1600,
            'shipping_fee' => 30,
            'total_amount' => 1630,
            'shipping_address' => 'Cairo',
        ]);
        $suborder = Suborder::create([
            'order_id' => $order->id,
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'status' => 'delivered',
            'fulfillment_type' => 'courier_delivery',
            'subtotal' => 1600,
            'shipping_fee' => 30,
            'total_amount' => 1630,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'suborder_id' => $suborder->id,
            'listing_id' => $listing->id,
            'product_variant_id' => $variant->id,
            'product_name_ar' => $product->name_ar,
            'product_name_en' => $product->name_en,
            'quantity' => 2,
            'unit_price' => 800,
            'total_price' => 1600,
        ]);

        return compact('owner', 'merchant', 'store', 'listing');
    }

    public function test_merchant_can_fetch_business_and_store_analytics(): void
    {
        $fixture = $this->seedFixture();
        Sanctum::actingAs($fixture['owner']);

        $res = $this->getJson('/api/v1/merchant/businesses/'.$fixture['merchant']->public_id.'/analytics?period=30d')
            ->assertOk()
            ->assertJsonPath('data.scope', 'business')
            ->assertJsonPath('data.summary.total_orders', 1)
            ->assertJsonPath('data.summary.completed_orders', 1)
            ->assertJsonCount(1, 'data.top_products')
            ->assertJsonCount(1, 'data.store_comparison')
            ->assertJsonCount(1, 'data.category_performance');

        $this->assertEquals(1600.0, (float) $res->json('data.summary.total_sales'));
        $this->assertEquals(1600.0, (float) $res->json('data.summary.average_order_value'));

        $this->getJson('/api/v1/merchant/stores/'.$fixture['store']->public_id.'/analytics?period=7d')
            ->assertOk()
            ->assertJsonPath('data.scope', 'store')
            ->assertJsonCount(0, 'data.store_comparison');
    }

    public function test_owner_can_invite_staff_via_phone_otp_and_staff_has_equal_operational_access(): void
    {
        $fixture = $this->seedFixture();
        $staffUser = User::factory()->create([
            'first_name' => 'Karim',
            'last_name' => 'Sami',
            'phone' => '+201099887766',
        ]);

        $capturedCode = null;
        $this->app->instance(SmsProvider::class, new class($capturedCode) implements SmsProvider
        {
            public function __construct(private ?string &$captured) {}

            public function sendOtp(string $phone, string $code): bool
            {
                $this->captured = $code;

                return true;
            }
        });

        Sanctum::actingAs($fixture['owner']);

        $this->postJson('/api/v1/merchant/businesses/'.$fixture['merchant']->public_id.'/team/send-otp', [
            'phone' => '01099887766',
        ])->assertOk()->assertJsonPath('data.otp_sent', true);

        $this->assertNotNull($capturedCode);

        // Wrong OTP rejected
        $this->postJson('/api/v1/merchant/businesses/'.$fixture['merchant']->public_id.'/team', [
            'phone' => '01099887766',
            'otp_code' => '000000',
        ])->assertUnprocessable();

        // Correct OTP adds staff
        $addRes = $this->postJson('/api/v1/merchant/businesses/'.$fixture['merchant']->public_id.'/team', [
            'phone' => '01099887766',
            'otp_code' => $capturedCode,
        ])->assertCreated()
            ->assertJsonPath('data.role', 'staff')
            ->assertJsonPath('data.status', 'active');

        $memberId = $addRes->json('data.id');

        // Staff has equal operational access (analytics, store update)
        Sanctum::actingAs($staffUser->fresh());
        $this->getJson('/api/v1/merchant/businesses/'.$fixture['merchant']->public_id.'/analytics')->assertOk();
        $this->patchJson('/api/v1/merchant/stores/'.$fixture['store']->public_id, [
            'name_en' => 'Delta Main Updated',
        ])->assertOk();

        // Suspend and remove staff as owner; owner cannot be removed
        Sanctum::actingAs($fixture['owner']);
        $this->patchJson('/api/v1/merchant/businesses/'.$fixture['merchant']->public_id.'/team/'.$memberId, [
            'status' => 'suspended',
        ])->assertOk()->assertJsonPath('data.status', 'suspended');

        $this->deleteJson('/api/v1/merchant/businesses/'.$fixture['merchant']->public_id.'/team/'.$memberId)
            ->assertOk()
            ->assertJsonPath('data.removed', true);
    }

    public function test_profile_preferences_and_cross_merchant_isolation(): void
    {
        $fixture = $this->seedFixture();
        Sanctum::actingAs($fixture['owner']);

        $this->patchJson('/api/v1/me', [
            'preferences' => [
                'orders_push' => true,
                'negotiations_push' => false,
            ],
        ])->assertOk();

        $this->assertTrue((bool) $fixture['owner']->fresh()->getPreference('orders_push'));
        $this->assertFalse((bool) $fixture['owner']->fresh()->getPreference('negotiations_push'));

        $otherUser = User::factory()->create();
        app(CreateMerchant::class)->execute($otherUser, new CreateMerchantData(
            displayName: 'Other Business',
            legalName: 'Other Business LLC',
            businessType: BusinessType::Retail,
        ));
        Sanctum::actingAs($otherUser);

        $this->getJson('/api/v1/merchant/businesses/'.$fixture['merchant']->public_id.'/analytics')->assertForbidden();
        $this->getJson('/api/v1/merchant/businesses/'.$fixture['merchant']->public_id.'/team')->assertForbidden();
    }
}
