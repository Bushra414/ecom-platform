<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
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
use Illuminate\Support\Facades\Crypt;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MerchantPhase8QaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
    }

    private function seedTwoMerchants(): array
    {
        $ownerA = User::factory()->create(['phone' => '+201000000001']);
        $merchantA = app(CreateMerchant::class)->execute($ownerA, new CreateMerchantData(
            displayName: 'Alpha Store Co',
            legalName: 'Alpha Store Co LLC',
            businessType: BusinessType::Retail,
        ));
        $merchantA->update(['status' => 'active']);

        $market = Market::query()->firstOrFail();
        $storeA = Store::create([
            'merchant_id' => $merchantA->id,
            'market_id' => $market->id,
            'name_ar' => 'فرع ألفا',
            'name_en' => 'Alpha Branch',
            'slug' => 'alpha-branch-'.uniqid(),
            'status' => StoreStatus::Active,
            'visibility' => StoreVisibility::Public,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);

        $category = Category::create([
            'name_ar' => 'إلكترونيات',
            'name_en' => 'Electronics',
            'slug' => 'electronics-'.uniqid(),
            'is_active' => true,
            'is_assignable' => true,
        ]);
        $product = Product::create([
            'primary_category_id' => $category->id,
            'name_ar' => 'كابل شحن',
            'name_en' => 'Charging Cable',
            'catalog_status' => CatalogStatus::Active,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'option_signature' => 'USB-C',
            'status' => 'active',
        ]);
        $listingA = Listing::create([
            'store_id' => $storeA->id,
            'merchant_id' => $merchantA->id,
            'product_variant_id' => $variant->id,
            'price' => 250,
            'condition' => 'new',
            'stock_quantity' => 10,
            'seller_sku' => 'CBL-01',
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
        ]);

        $customer = User::factory()->create(['first_name' => 'Youssef', 'last_name' => 'Adel']);
        $customer->assignRole('customer');

        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::Pending,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'subtotal' => 500,
            'shipping_fee' => 0,
            'total_amount' => 500,
            'shipping_address' => 'Store Pickup',
        ]);

        $suborder = Suborder::create([
            'order_id' => $order->id,
            'merchant_id' => $merchantA->id,
            'store_id' => $storeA->id,
            'status' => 'pending',
            'fulfillment_type' => 'store_pickup',
            'subtotal' => 500,
            'shipping_fee' => 0,
            'total_amount' => 500,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'suborder_id' => $suborder->id,
            'listing_id' => $listingA->id,
            'product_variant_id' => $variant->id,
            'product_name_ar' => $product->name_ar,
            'product_name_en' => $product->name_en,
            'quantity' => 2,
            'unit_price' => 250,
            'total_price' => 500,
        ]);

        $ownerB = User::factory()->create(['phone' => '+201000000002']);
        app(CreateMerchant::class)->execute($ownerB, new CreateMerchantData(
            displayName: 'Beta Store Co',
            legalName: 'Beta Store Co LLC',
            businessType: BusinessType::Retail,
        ));

        return compact('ownerA', 'merchantA', 'storeA', 'listingA', 'suborder', 'customer', 'ownerB');
    }

    public function test_unauthenticated_and_customer_users_cannot_access_merchant_endpoints(): void
    {
        $f = $this->seedTwoMerchants();

        // Unauthenticated -> 401
        $this->getJson("/api/v1/merchant/businesses/{$f['merchantA']->public_id}/orders")->assertUnauthorized();
        $this->getJson("/api/v1/merchant/stores/{$f['storeA']->public_id}/finance/overview")->assertUnauthorized();
        $this->getJson("/api/v1/merchant/businesses/{$f['merchantA']->public_id}/analytics")->assertUnauthorized();
        $this->getJson("/api/v1/merchant/businesses/{$f['merchantA']->public_id}/team")->assertUnauthorized();

        // Customer-only -> 403
        Sanctum::actingAs($f['customer']);
        $this->getJson("/api/v1/merchant/businesses/{$f['merchantA']->public_id}/orders")->assertForbidden();
        $this->getJson("/api/v1/merchant/stores/{$f['storeA']->public_id}/inventory")->assertForbidden();
        $this->getJson("/api/v1/merchant/businesses/{$f['merchantA']->public_id}/finance/overview")->assertForbidden();
        $this->getJson("/api/v1/merchant/businesses/{$f['merchantA']->public_id}/disputes")->assertForbidden();
        $this->getJson("/api/v1/merchant/businesses/{$f['merchantA']->public_id}/analytics")->assertForbidden();
        $this->getJson("/api/v1/merchant/businesses/{$f['merchantA']->public_id}/team")->assertForbidden();
    }

    public function test_cross_merchant_isolation_and_read_only_finance_routes(): void
    {
        $f = $this->seedTwoMerchants();
        Sanctum::actingAs($f['ownerB']);

        $this->getJson("/api/v1/merchant/businesses/{$f['merchantA']->public_id}/orders")->assertForbidden();
        $this->getJson("/api/v1/merchant/orders/{$f['suborder']->public_id}")->assertForbidden();
        $this->postJson("/api/v1/merchant/orders/{$f['suborder']->public_id}/status", ['status' => 'confirmed'])->assertForbidden();
        $this->getJson("/api/v1/merchant/stores/{$f['storeA']->public_id}/finance/overview")->assertForbidden();
        $this->getJson("/api/v1/merchant/businesses/{$f['merchantA']->public_id}/analytics")->assertForbidden();
        $this->getJson("/api/v1/merchant/businesses/{$f['merchantA']->public_id}/team")->assertForbidden();

        // Read-only finance enforcement for ownerA
        Sanctum::actingAs($f['ownerA']);
        $this->postJson("/api/v1/merchant/businesses/{$f['merchantA']->public_id}/finance/overview", ['gross_sales' => 999999])
            ->assertStatus(405);
        $this->postJson("/api/v1/merchant/businesses/{$f['merchantA']->public_id}/settlements", ['net_payout' => 999999])
            ->assertStatus(405);
    }

    public function test_end_to_end_store_pickup_order_to_ledger_and_analytics(): void
    {
        $f = $this->seedTwoMerchants();
        Sanctum::actingAs($f['ownerA']);

        // Confirm -> Prepare -> Ready for pickup (generates encrypted OTP)
        $this->postJson("/api/v1/merchant/orders/{$f['suborder']->public_id}/status", ['status' => 'confirmed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');

        $this->postJson("/api/v1/merchant/orders/{$f['suborder']->public_id}/status", ['status' => 'in_preparation'])
            ->assertOk()
            ->assertJsonPath('data.status', 'in_preparation');

        $this->postJson("/api/v1/merchant/orders/{$f['suborder']->public_id}/status", ['status' => 'ready_for_pickup'])
            ->assertOk()
            ->assertJsonPath('data.status', 'ready_for_pickup')
            ->assertJsonPath('data.can_verify_pickup_otp', true);

        $suborder = $f['suborder']->fresh();
        $otp = Crypt::decryptString($suborder->delivery_otp_encrypted);

        // Verify pickup OTP -> Delivered + Financial Ledger recorded
        $this->postJson("/api/v1/merchant/orders/{$f['suborder']->public_id}/verify-delivery-otp", [
            'delivery_otp' => $otp,
        ])->assertOk()->assertJsonPath('data.status', 'delivered');

        $finance = $this->getJson("/api/v1/merchant/stores/{$f['storeA']->public_id}/finance/overview")
            ->assertOk();
        $this->assertGreaterThan(0.0, (float) $finance->json('data.gross_sales'));

        $analytics = $this->getJson("/api/v1/merchant/stores/{$f['storeA']->public_id}/analytics?period=30d")
            ->assertOk()
            ->assertJsonPath('data.summary.total_orders', 1)
            ->assertJsonPath('data.summary.completed_orders', 1);
        $this->assertEquals(500.0, (float) $analytics->json('data.summary.total_sales'));
    }
}
