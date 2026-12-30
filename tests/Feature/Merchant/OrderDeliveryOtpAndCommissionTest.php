<?php

namespace Tests\Feature\Merchant;

use App\Models\User;
use App\Modules\Catalog\Enums\CatalogStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Enums\LedgerEntryType;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\PlatformCommissionConfig;
use App\Modules\Orders\Models\RefundRequest;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\OrderFulfillmentService;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Models\Market;
use Database\Seeders\CategoryAndBrandSeeder;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StoreTypeAndCategoryAttributeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderDeliveryOtpAndCommissionTest extends TestCase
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

    private function setupMerchantWithOrder(
        string $paymentMethod = 'cash_on_delivery',
        float $orderAmount = 1000.00,
        string $fulfillmentType = 'store_pickup',
    ): array {
        $owner = User::factory()->create(['name' => 'Adel Store Owner']);
        $owner->assignRole('merchant');

        $customer = User::factory()->create(['name' => 'Ahmed Customer', 'phone' => '+201099887766']);
        $customer->assignRole('customer');

        $merchant = app(CreateMerchant::class)->execute($owner, new CreateMerchantData(
            displayName: 'Adel Mobiles',
            legalName: 'Adel Mobiles Co.',
            businessType: BusinessType::Retail
        ));
        $merchant->update(['verification_status' => VerificationStatus::Approved]);

        $market = Market::where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'محل عادل للموبايلات',
            addressText: 'شارع عبد العزيز، القاهرة'
        ));
        $store->update(['verification_status' => StoreVerificationStatus::Verified]);

        $category = Category::where('slug', 'mobile-phones')->firstOrFail();
        $product = Product::create([
            'name_ar' => 'ريدمي 13',
            'name_en' => 'Redmi 13',
            'primary_category_id' => $category->id,
            'catalog_status' => CatalogStatus::Active,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'canonical_sku' => 'REDMI-13-128',
            'status' => 'active',
        ]);
        $listing = Listing::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'product_variant_id' => $variant->id,
            'price' => $orderAmount,
            'stock_quantity' => 10,
            'condition' => 'new',
            'status' => 'active',
        ]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'order_number' => 'ORD-'.random_int(100000, 999999),
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => $paymentMethod,
            'subtotal' => $orderAmount,
            'shipping_fee' => 0,
            'total_amount' => $orderAmount,
        ]);

        $suborder = Suborder::create([
            'order_id' => $order->id,
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'suborder_number' => 'SUB-'.random_int(100000, 999999),
            'status' => 'pending',
            'fulfillment_type' => $fulfillmentType,
            'subtotal' => $orderAmount,
            'shipping_fee' => 0,
            'total_amount' => $orderAmount,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'suborder_id' => $suborder->id,
            'listing_id' => $listing->id,
            'product_variant_id' => $variant->id,
            'product_name_ar' => $product->name_ar,
            'unit_price' => $orderAmount,
            'quantity' => 1,
            'total_price' => $orderAmount,
        ]);

        return [$owner, $customer, $merchant, $store, $suborder];
    }

    public function test_delivery_cannot_be_confirmed_without_valid_customer_otp(): void
    {
        [$owner, $customer, $merchant, $store, $suborder] = $this->setupMerchantWithOrder();

        // 1. Merchant confirms and marks as preparing
        $service = app(OrderFulfillmentService::class);
        $service->transitionStatus($suborder, 'in_preparation', $owner);

        // 2. Ready for store pickup generates 6-digit OTP on the suborder
        $service->transitionStatus($suborder, 'ready_for_pickup', $owner);
        $this->assertNotEmpty($suborder->fresh()->delivery_otp);
        $this->assertEquals(6, strlen($suborder->fresh()->delivery_otp));

        // 3. Attempting to mark delivered directly without verifying OTP throws validation exception
        $this->expectException(ValidationException::class);
        $service->transitionStatus($suborder->fresh(), 'delivered', $owner);
    }

    public function test_merchant_cannot_verify_delivery_otp_for_courier_order(): void
    {
        [$owner, $customer, $merchant, $store, $suborder] = $this->setupMerchantWithOrder('cash_on_delivery', 1000.00, 'courier_delivery');

        $service = app(OrderFulfillmentService::class);
        $service->transitionStatus($suborder, 'out_for_delivery', $owner);

        // Courier suborders do not generate a separate suborder delivery OTP
        $this->assertNull($suborder->fresh()->delivery_otp);

        // Merchant web endpoint rejects verifying courier orders
        $response = $this->actingAs($owner)->post("/merchant/orders/{$suborder->public_id}/verify-delivery-otp", [
            'delivery_otp' => '123456',
        ]);
        $response->assertSessionHasErrors('delivery_otp');
    }

    public function test_verifying_valid_customer_otp_transitions_suborder_and_records_cod_commission(): void
    {
        [$owner, $customer, $merchant, $store, $suborder] = $this->setupMerchantWithOrder('cash_in_store', 1000.00, 'store_pickup');

        $service = app(OrderFulfillmentService::class);
        $service->transitionStatus($suborder, 'ready_for_pickup', $owner);
        $otp = $suborder->fresh()->delivery_otp;

        // Verify with wrong OTP fails via web endpoint
        $failResponse = $this->actingAs($owner)->post("/merchant/orders/{$suborder->public_id}/verify-delivery-otp", [
            'delivery_otp' => '000000',
        ]);
        $failResponse->assertSessionHasErrors('delivery_otp');

        // Verify with correct OTP succeeds
        $passResponse = $this->actingAs($owner)->post("/merchant/orders/{$suborder->public_id}/verify-delivery-otp", [
            'delivery_otp' => $otp,
        ]);
        $passResponse->assertSessionHas('success');

        $updatedSuborder = $suborder->fresh();
        $this->assertEquals('delivered', $updatedSuborder->status);
        $this->assertNotNull($updatedSuborder->delivery_otp_verified_at);

        // Verify status history
        $this->assertDatabaseHas('suborder_status_history', [
            'suborder_id' => $suborder->id,
            'to_status' => 'delivered',
            'actor_id' => $owner->id,
        ]);

        // Verify Platform Commission for cash_in_store store pickup (10% default)
        $this->assertDatabaseHas('merchant_financial_ledgers', [
            'merchant_id' => $merchant->id,
            'suborder_id' => $suborder->id,
            'entry_type' => LedgerEntryType::CommissionObligation->value,
            'payment_method' => 'cash_in_store',
            'gross_amount' => 1000.0000,
            'commission_rate' => 10.00,
            'commission_amount' => 100.0000,
            'running_balance_cod_debt' => 100.0000,
        ]);
    }

    public function test_online_payment_order_records_net_credit_and_commission_reversal_on_refund(): void
    {
        [$owner, $customer, $merchant, $store, $suborder] = $this->setupMerchantWithOrder('card', 2000.00, 'store_pickup');

        $service = app(OrderFulfillmentService::class);
        $service->transitionStatus($suborder, 'ready_for_pickup', $owner);
        $otp = $suborder->fresh()->delivery_otp;

        // Deliver
        $service->verifyDeliveryOtpAndComplete($suborder, $otp, $owner);

        // Verify Online Credit: 10% of 2000 = 200 EGP commission, 1800 EGP net payable
        $this->assertDatabaseHas('merchant_financial_ledgers', [
            'merchant_id' => $merchant->id,
            'suborder_id' => $suborder->id,
            'entry_type' => LedgerEntryType::OrderCredit->value,
            'payment_method' => 'card',
            'gross_amount' => 2000.0000,
            'commission_amount' => 200.0000,
            'net_merchant_amount' => 1800.0000,
            'running_balance_net' => 1800.0000,
        ]);

        // Customer files a refund request for 2000
        $refund = RefundRequest::create([
            'order_id' => $suborder->order_id,
            'suborder_id' => $suborder->id,
            'customer_id' => $customer->id,
            'merchant_id' => $merchant->id,
            'reason' => 'item_damaged',
            'amount' => 2000.00,
            'status' => 'pending',
        ]);

        // Merchant accepts refund claim
        $service->respondToDispute($refund, 'accepted');

        $this->assertEquals('approved', $refund->fresh()->status);

        // Verify reversing ledger entry
        $this->assertDatabaseHas('merchant_financial_ledgers', [
            'merchant_id' => $merchant->id,
            'refund_request_id' => $refund->id,
            'entry_type' => LedgerEntryType::RefundDebit->value,
            'running_balance_net' => 0.0000,
        ]);
    }

    public function test_commission_excludes_shipping_fee_and_respects_store_override(): void
    {
        [$owner, $customer, $merchant, $store, $suborder] = $this->setupMerchantWithOrder('cash_in_store', 1000.00, 'store_pickup');
        $suborder->update([
            'subtotal' => 1000.00,
            'shipping_fee' => 50.00,
            'total_amount' => 1050.00,
        ]);

        PlatformCommissionConfig::create([
            'scope_type' => 'store',
            'scope_id' => $store->id,
            'percentage_rate' => 8.00,
            'is_active' => true,
        ]);

        $service = app(OrderFulfillmentService::class);
        $service->transitionStatus($suborder->fresh(), 'ready_for_pickup', $owner);
        $otp = $suborder->fresh()->delivery_otp;

        $service->verifyDeliveryOtpAndComplete($suborder->fresh(), $otp, $owner);

        // 8% of subtotal 1000.00 = 80.00 (shipping_fee 50.00 is excluded)
        $this->assertDatabaseHas('merchant_financial_ledgers', [
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'suborder_id' => $suborder->id,
            'gross_amount' => 1000.0000,
            'commission_rate' => 8.00,
            'commission_amount' => 80.0000,
            'net_merchant_amount' => 920.0000,
            'running_balance_cod_debt' => 80.0000,
        ]);
    }
}
