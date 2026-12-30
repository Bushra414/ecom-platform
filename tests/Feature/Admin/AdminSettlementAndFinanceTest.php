<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Orders\Enums\LedgerEntryType;
use App\Modules\Orders\Models\MerchantFinancialLedger;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\SettlementService;
use App\Modules\Stores\Actions\CreateStore;
use App\Modules\Stores\Data\CreateStoreData;
use App\Modules\Stores\Models\Market;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AdminSettlementAndFinanceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeographyAndMarketSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('super_admin');
    }

    public function test_settlement_lifecycle_prevents_duplicate_settlement_and_supports_csv_export(): void
    {
        $owner = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($owner, new CreateMerchantData(
            displayName: 'Settle Merchant',
            businessType: BusinessType::Retail,
        ));
        $market = Market::where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'متجر التسوية',
            nameEn: 'Settle Store',
        ));
        $customer = User::factory()->create();
        $order = Order::create([
            'order_number' => 'ORD-SET-1',
            'customer_id' => $customer->id,
            'status' => 'completed',
            'payment_method' => 'card',
            'payment_status' => 'paid',
            'subtotal' => 1000,
            'shipping_fee' => 0,
            'discount_amount' => 0,
            'total_amount' => 1000,
        ]);
        $suborder = Suborder::create([
            'order_id' => $order->id,
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'suborder_number' => 'SUB-SET-1',
            'status' => 'completed',
            'subtotal' => 1000,
            'shipping_fee' => 0,
            'total_amount' => 1000,
        ]);

        MerchantFinancialLedger::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'suborder_id' => $suborder->id,
            'entry_type' => LedgerEntryType::OrderCredit,
            'payment_method' => 'card',
            'gross_amount' => 1000,
            'commission_rate' => 10.00,
            'commission_amount' => 100,
            'net_merchant_amount' => 900,
            'running_balance_net' => 900,
        ]);

        $service = app(SettlementService::class);
        $settlement = $service->createBatch($merchant, Carbon::today()->subDay(), Carbon::today()->addDay(), $this->admin);

        $this->assertSame('pending_approval', $settlement->status);
        $this->assertSame('900.0000', $settlement->net_payout);

        // Duplicate batch creation must fail because ledger entries are already claimed
        $this->expectException(ValidationException::class);
        $service->createBatch($merchant, Carbon::today()->subDay(), Carbon::today()->addDay(), $this->admin);
    }

    public function test_settlement_approve_manual_payment_reconcile_and_csv_export(): void
    {
        $owner = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($owner, new CreateMerchantData(
            displayName: 'Export Merchant',
            businessType: BusinessType::Retail,
        ));
        $market = Market::where('status', 'active')->firstOrFail();
        $store = app(CreateStore::class)->execute($merchant, new CreateStoreData(
            marketId: $market->id,
            nameAr: 'متجر',
            nameEn: 'Export Store',
        ));
        $customer = User::factory()->create();
        $order = Order::create([
            'order_number' => 'ORD-EXP-1',
            'customer_id' => $customer->id,
            'status' => 'completed',
            'payment_method' => 'card',
            'payment_status' => 'paid',
            'subtotal' => 2000,
            'shipping_fee' => 0,
            'discount_amount' => 0,
            'total_amount' => 2000,
        ]);
        $suborder = Suborder::create([
            'order_id' => $order->id,
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'suborder_number' => 'SUB-EXP-1',
            'status' => 'completed',
            'subtotal' => 2000,
            'shipping_fee' => 0,
            'total_amount' => 2000,
        ]);
        MerchantFinancialLedger::create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'suborder_id' => $suborder->id,
            'entry_type' => LedgerEntryType::OrderCredit,
            'payment_method' => 'card',
            'gross_amount' => 2000,
            'commission_rate' => 10.00,
            'commission_amount' => 200,
            'net_merchant_amount' => 1800,
            'running_balance_net' => 1800,
        ]);

        $service = app(SettlementService::class);
        $settlement = $service->createBatch($merchant, Carbon::today()->subDay(), Carbon::today()->addDay(), $this->admin);

        $this->actingAs($this->admin)->post(route('admin.settlements.approve', $settlement))->assertRedirect();
        $this->actingAs($this->admin)->post(route('admin.settlements.record-payment', $settlement), ['payout_reference' => 'BANK-TX-991'])->assertRedirect();
        $this->actingAs($this->admin)->post(route('admin.settlements.reconcile', $settlement), ['notes' => 'Matched bank statement'])->assertRedirect();

        $this->assertSame('reconciled', $settlement->fresh()->status);

        $this->actingAs($this->admin)->get(route('admin.settlements.export'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.finance.overview'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.finance.export', ['type' => 'commissions']))->assertStatus(200);
    }
}
