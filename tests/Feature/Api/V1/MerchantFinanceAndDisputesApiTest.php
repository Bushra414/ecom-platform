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
use App\Modules\Orders\Enums\LedgerEntryType;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentMethod;
use App\Modules\Orders\Models\MerchantFinancialLedger;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\RefundRequest;
use App\Modules\Orders\Models\Settlement;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MerchantFinanceAndDisputesApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
    }

    private function seedMerchantFixture(): array
    {
        $merchantUser = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($merchantUser, new CreateMerchantData(
            displayName: 'Cairo Tech Hub',
            legalName: 'Cairo Tech Hub LLC',
            businessType: BusinessType::Retail,
        ));
        $merchant->update(['status' => 'active']);

        $market = Market::query()->firstOrFail();
        $store = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'name_ar' => 'فرع التحرير',
            'name_en' => 'Tahrir Branch',
            'slug' => 'tahrir-branch-'.uniqid(),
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
            'name_ar' => 'سماعة بلوتوث',
            'name_en' => 'Bluetooth Headset',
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
            'price' => 1000,
            'condition' => 'new',
            'stock_quantity' => 10,
            'seller_sku' => 'HEAD-BLK',
            'status' => ListingStatus::Active,
            'visibility' => ListingVisibility::Public,
        ]);

        $customer = User::factory()->create(['first_name' => 'Mona', 'last_name' => 'Ali']);
        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::Completed,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'subtotal' => 1000,
            'shipping_fee' => 30,
            'total_amount' => 1030,
            'shipping_address' => '10 Dokki St, Giza',
        ]);

        $suborder = Suborder::create([
            'order_id' => $order->id,
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'status' => 'delivered',
            'fulfillment_type' => 'courier_delivery',
            'subtotal' => 1000,
            'shipping_fee' => 30,
            'total_amount' => 1030,
            'commission_amount' => 100,
            'net_merchant_amount' => 900,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'suborder_id' => $suborder->id,
            'listing_id' => $listing->id,
            'product_variant_id' => $variant->id,
            'product_name_ar' => $product->name_ar,
            'product_name_en' => $product->name_en,
            'quantity' => 1,
            'unit_price' => 1000,
            'total_price' => 1000,
        ]);

        $settlement = Settlement::create([
            'merchant_id' => $merchant->id,
            'batch_number' => 'SET-2026-0001',
            'period_start' => now()->subDays(7)->toDateString(),
            'period_end' => now()->toDateString(),
            'gross_sales' => 1000,
            'commission_fee' => 100,
            'gateway_fee' => 0,
            'refund_adjustments' => 0,
            'manual_adjustments' => 0,
            'net_payout' => 900,
            'status' => 'pending',
        ]);

        $ledgerCredit = MerchantFinancialLedger::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'suborder_id' => $suborder->id,
            'settlement_id' => $settlement->id,
            'entry_type' => LedgerEntryType::OrderCredit,
            'payment_method' => 'card',
            'gross_amount' => 1000,
            'commission_rate' => 10.00,
            'commission_amount' => 100,
            'net_merchant_amount' => 900,
            'running_balance_net' => 900,
            'running_balance_cod_debt' => 50,
            'description_ar' => 'قيد مبيعات أونلاين',
            'description_en' => 'Online order credit',
            'reference_id' => $suborder->suborder_number,
        ]);

        $refundRequest = RefundRequest::create([
            'order_id' => $order->id,
            'suborder_id' => $suborder->id,
            'customer_id' => $customer->id,
            'merchant_id' => $merchant->id,
            'reason' => 'damaged_item',
            'description' => 'Box arrived crushed and item is scratched.',
            'amount' => 1000,
            'status' => 'pending',
        ]);

        return compact('merchantUser', 'merchant', 'store', 'order', 'suborder', 'settlement', 'ledgerCredit', 'refundRequest');
    }

    public function test_merchant_can_read_finance_overview_ledger_and_settlements(): void
    {
        $fixture = $this->seedMerchantFixture();
        Sanctum::actingAs($fixture['merchantUser']);

        $overview = $this->getJson('/api/v1/merchant/businesses/'.$fixture['merchant']->public_id.'/finance/overview')
            ->assertOk()
            ->assertJsonPath('data.is_read_only', true)
            ->assertJsonPath('data.currency', 'EGP')
            ->assertJsonPath('data.pending_settlements_count', 1);

        $this->assertEquals(1000.0, (float) $overview->json('data.gross_sales'));
        $this->assertEquals(100.0, (float) $overview->json('data.platform_commission'));
        $this->assertEquals(900.0, (float) $overview->json('data.net_earnings'));
        $this->assertEquals(50.0, (float) $overview->json('data.outstanding_cod_debt'));
        $this->assertEquals(900.0, (float) $overview->json('data.payable_online_balance'));

        $this->getJson('/api/v1/merchant/stores/'.$fixture['store']->public_id.'/finance/overview')
            ->assertOk()
            ->assertJsonPath('data.scope', 'store')
            ->assertJsonPath('data.store_id', $fixture['store']->public_id);

        $this->getJson('/api/v1/merchant/businesses/'.$fixture['merchant']->public_id.'/finance/ledger?entry_type=order_credit')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $fixture['ledgerCredit']->public_id);

        $this->getJson('/api/v1/merchant/businesses/'.$fixture['merchant']->public_id.'/settlements')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.batch_number', 'SET-2026-0001');

        $this->getJson('/api/v1/merchant/settlements/'.$fixture['settlement']->public_id)
            ->assertOk()
            ->assertJsonPath('data.batch_number', 'SET-2026-0001')
            ->assertJsonCount(1, 'data.ledger_entries');
    }

    public function test_merchant_can_list_inspect_and_contest_dispute_with_evidence(): void
    {
        Storage::fake('public');
        $fixture = $this->seedMerchantFixture();
        Sanctum::actingAs($fixture['merchantUser']);

        $this->getJson('/api/v1/merchant/businesses/'.$fixture['merchant']->public_id.'/disputes')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('counts.pending', 1)
            ->assertJsonPath('data.0.id', $fixture['refundRequest']->public_id);

        $this->getJson('/api/v1/merchant/stores/'.$fixture['store']->public_id.'/disputes')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/merchant/disputes/'.$fixture['refundRequest']->public_id)
            ->assertOk()
            ->assertJsonPath('data.can_respond', true)
            ->assertJsonCount(1, 'data.items');

        $this->post('/api/v1/merchant/disputes/'.$fixture['refundRequest']->public_id.'/respond', [
            'response' => 'contested',
            'notes' => 'Item was sealed and inspected before courier handover.',
            'merchant_evidence' => [
                UploadedFile::fake()->createWithContent(
                    'seal.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
                ),
            ],
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.merchant_response', 'contested')
            ->assertJsonPath('data.status', 'under_review')
            ->assertJsonPath('data.can_respond', false);

        $this->assertDatabaseHas('refund_requests', [
            'id' => $fixture['refundRequest']->id,
            'merchant_response' => 'contested',
            'status' => 'under_review',
        ]);
    }

    public function test_other_merchant_cannot_access_finance_or_disputes(): void
    {
        $fixture = $this->seedMerchantFixture();

        $otherUser = User::factory()->create();
        app(CreateMerchant::class)->execute($otherUser, new CreateMerchantData(
            displayName: 'Other Merchant',
            legalName: 'Other Merchant LLC',
            businessType: BusinessType::Retail,
        ));
        Sanctum::actingAs($otherUser);

        $this->getJson('/api/v1/merchant/businesses/'.$fixture['merchant']->public_id.'/finance/overview')->assertForbidden();
        $this->getJson('/api/v1/merchant/stores/'.$fixture['store']->public_id.'/finance/ledger')->assertForbidden();
        $this->getJson('/api/v1/merchant/settlements/'.$fixture['settlement']->public_id)->assertForbidden();
        $this->getJson('/api/v1/merchant/businesses/'.$fixture['merchant']->public_id.'/disputes')->assertForbidden();
        $this->getJson('/api/v1/merchant/disputes/'.$fixture['refundRequest']->public_id)->assertForbidden();
        $this->postJson('/api/v1/merchant/disputes/'.$fixture['refundRequest']->public_id.'/respond', [
            'response' => 'accepted',
        ])->assertForbidden();
    }
}
