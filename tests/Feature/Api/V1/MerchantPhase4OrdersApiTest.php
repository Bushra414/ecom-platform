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

class MerchantPhase4OrdersApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
    }

    private function seedMerchantOrder(string $fulfillmentType = 'courier_delivery'): array
    {
        $merchantUser = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($merchantUser, new CreateMerchantData(
            displayName: 'Nile Electronics',
            legalName: 'Nile Electronics LLC',
            businessType: BusinessType::Retail,
        ));
        $merchant->update(['status' => 'active']);

        $market = Market::query()->firstOrFail();
        $store = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'name_ar' => 'فرع النيل',
            'name_en' => 'Nile Branch',
            'slug' => 'nile-branch-'.uniqid(),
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
            'name_ar' => 'شاحن سريع',
            'name_en' => 'Fast Charger',
            'catalog_status' => CatalogStatus::Active,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'option_signature' => '65W-Black',
            'status' => 'active',
        ]);
        $listing = Listing::create([
            'store_id' => $store->id,
            'merchant_id' => $merchant->id,
            'product_variant_id' => $variant->id,
            'price' => 1200,
            'condition' => 'new',
            'stock_quantity' => 5,
            'seller_sku' => 'CHG-65W',
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
        ]);

        $customer = User::factory()->create(['first_name' => 'Ahmed', 'last_name' => 'Hassan']);
        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::Pending,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'subtotal' => 2400,
            'shipping_fee' => $fulfillmentType === 'courier_delivery' ? 40 : 0,
            'total_amount' => $fulfillmentType === 'courier_delivery' ? 2440 : 2400,
            'shipping_address' => '15 Tahrir Square, Cairo',
        ]);

        $suborder = Suborder::create([
            'order_id' => $order->id,
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'status' => 'pending',
            'fulfillment_type' => $fulfillmentType,
            'subtotal' => 2400,
            'shipping_fee' => $fulfillmentType === 'courier_delivery' ? 40 : 0,
            'total_amount' => $fulfillmentType === 'courier_delivery' ? 2440 : 2400,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'suborder_id' => $suborder->id,
            'listing_id' => $listing->id,
            'product_variant_id' => $variant->id,
            'product_name_ar' => 'شاحن سريع',
            'product_name_en' => 'Fast Charger',
            'unit_price' => 1200,
            'quantity' => 2,
            'total_price' => 2400,
        ]);

        return [$merchantUser, $merchant, $store, $listing, $suborder];
    }

    public function test_courier_order_requires_weight_range_and_transitions_to_driver_handover(): void
    {
        [$user, $merchant, $store, , $suborder] = $this->seedMerchantOrder('courier_delivery');
        Sanctum::actingAs($user);

        // Business-wide and store-scoped order inbox
        $this->getJson("/api/v1/merchant/businesses/{$merchant->public_id}/orders")
            ->assertOk()
            ->assertJsonPath('counts.pending', 1)
            ->assertJsonPath('data.0.id', $suborder->public_id);

        $this->getJson("/api/v1/merchant/stores/{$store->public_id}/orders?status=pending&q=Ahmed")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Confirming courier_delivery without weight_range fails validation
        $this->postJson("/api/v1/merchant/orders/{$suborder->public_id}/status", [
            'status' => 'confirmed',
        ])->assertStatus(422);

        // Confirming with weight_range succeeds
        $this->postJson("/api/v1/merchant/orders/{$suborder->public_id}/status", [
            'status' => 'confirmed',
            'weight_range' => '2_to_5kg',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.weight_range', '2_to_5kg')
            ->assertJsonPath('data.can_verify_pickup_otp', false);

        // Preparation -> Handed to driver
        $this->postJson("/api/v1/merchant/orders/{$suborder->public_id}/status", [
            'status' => 'in_preparation',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'in_preparation');

        $this->postJson("/api/v1/merchant/orders/{$suborder->public_id}/status", [
            'status' => 'handed_to_courier',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'handed_to_courier')
            ->assertJsonPath('data.can_verify_pickup_otp', false);
    }

    public function test_store_pickup_flow_and_otp_verification(): void
    {
        [$user, , , , $suborder] = $this->seedMerchantOrder('store_pickup');
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/merchant/orders/{$suborder->public_id}/status", [
            'status' => 'confirmed',
        ])->assertOk();

        $this->postJson("/api/v1/merchant/orders/{$suborder->public_id}/status", [
            'status' => 'in_preparation',
        ])->assertOk();

        $readyRes = $this->postJson("/api/v1/merchant/orders/{$suborder->public_id}/status", [
            'status' => 'ready_for_pickup',
        ])
            ->assertOk()
            ->assertJsonPath('data.can_verify_pickup_otp', true);

        $otp = Crypt::decryptString($suborder->fresh()->delivery_otp_encrypted);
        $this->assertNotNull($otp);

        // Wrong OTP rejected
        $this->postJson("/api/v1/merchant/orders/{$suborder->public_id}/verify-delivery-otp", [
            'delivery_otp' => '000000',
        ])->assertStatus(422);

        // Valid OTP completes pickup
        $this->postJson("/api/v1/merchant/orders/{$suborder->public_id}/verify-delivery-otp", [
            'delivery_otp' => $otp,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'delivered')
            ->assertJsonPath('data.can_verify_pickup_otp', false);
    }

    public function test_merchant_cancellation_restores_stock_and_enforces_cross_merchant_isolation(): void
    {
        [$user, , , $listing, $suborder] = $this->seedMerchantOrder('courier_delivery');
        [$otherUser] = $this->seedMerchantOrder('courier_delivery');

        // Cross-merchant access blocked
        Sanctum::actingAs($otherUser);
        $this->getJson("/api/v1/merchant/orders/{$suborder->public_id}")->assertStatus(403);
        $this->postJson("/api/v1/merchant/orders/{$suborder->public_id}/status", ['status' => 'confirmed'])->assertStatus(403);

        // Owner cancels pending order -> stock restored (+2 => 7)
        Sanctum::actingAs($user);
        $this->postJson("/api/v1/merchant/orders/{$suborder->public_id}/status", [
            'status' => 'cancelled',
            'notes' => 'Out of stock in branch',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertEquals(7, $listing->fresh()->stock_quantity);
    }
}
