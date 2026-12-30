<?php

namespace Tests\Feature\Finance;

use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use App\Models\User;
use App\Modules\Delivery\Enums\DriverAccountStatus;
use App\Modules\Delivery\Enums\DriverVerificationStatus;
use App\Modules\Delivery\Models\DeliveryTransaction;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Delivery\Models\FinancialDiscrepancy;
use App\Modules\Delivery\Services\DriverReconciliationService;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Orders\Enums\LedgerEntryType;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentMethod;
use App\Modules\Orders\Models\MerchantFinancialLedger;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Settlement;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\SettlementService;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Services\Finance\LedgerService;
use App\Services\Finance\Money;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

class LedgerAndHandoffTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $driverUser;

    private Driver $driver;

    private Order $order;

    private Suborder $suborder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, GeographyAndMarketSeeder::class]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('super_admin');

        $this->driverUser = User::factory()->create(['phone' => '+201055511122']);
        $this->driverUser->assignRole('driver');

        $this->driver = Driver::create([
            'user_id' => $this->driverUser->id,
            'name_ar' => 'سائق تجربة',
            'name_en' => 'Test Driver',
            'national_id' => '29901015551122',
            'phone' => '+201055511122',
            'license_number' => 'LIC-FIN-1',
            'verification_status' => DriverVerificationStatus::Verified,
            'account_status' => DriverAccountStatus::Active,
            'availability_status' => 'online',
        ]);

        $merchantUser = User::factory()->create();
        $merchant = app(CreateMerchant::class)->execute($merchantUser, new CreateMerchantData(
            displayName: 'Cairo Merchant',
            legalName: 'Cairo Merchant LLC',
            businessType: BusinessType::Retail,
        ));
        $merchant->update(['status' => 'active']);

        $market = Market::query()->firstOrFail();
        $store = Store::create([
            'merchant_id' => $merchant->id,
            'market_id' => $market->id,
            'name_ar' => 'فرع وسط البلد',
            'name_en' => 'Downtown Branch',
            'slug' => 'downtown-'.uniqid(),
            'status' => StoreStatus::Active,
            'visibility' => StoreVisibility::Public,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);

        $customer = User::factory()->create();
        $this->order = Order::create([
            'customer_id' => $customer->id,
            'status' => OrderStatus::Confirmed,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'subtotal' => 300.00,
            'shipping_fee' => 50.00,
            'total_amount' => 350.00,
            'shipping_address' => 'Cairo, Egypt',
        ]);

        $this->suborder = Suborder::create([
            'order_id' => $this->order->id,
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'driver_id' => $this->driver->id,
            'status' => 'delivered',
            'fulfillment_type' => 'courier_delivery',
            'subtotal' => 300.00,
            'shipping_fee' => 50.00,
            'total_amount' => 350.00,
        ]);
    }

    public function test_money_helper_converts_piasters_without_float_drift(): void
    {
        $this->assertSame(35000, Money::toPiasters('350.00'));
        $this->assertSame(1999, Money::toPiasters('19.99'));
        $this->assertSame(1005, Money::toPiasters('10.045'));
        $this->assertSame('350.00', Money::fromPiasters(35000));
        $this->assertSame('-12.50', Money::fromPiasters(-1250));
    }

    public function test_ledger_enforces_balance_immutability_and_reversal(): void
    {
        $ledger = app(LedgerService::class);

        $this->expectException(InvalidArgumentException::class);
        $ledger->post('invalid_test', [
            ['account' => LedgerService::ACC_DRIVER_CASH_HELD, 'direction' => 'debit', 'amount_piasters' => 35000],
            ['account' => LedgerService::ACC_MERCHANT_PAYABLE, 'direction' => 'credit', 'amount_piasters' => 30000],
        ]);
    }

    public function test_posted_ledger_entries_cannot_be_updated_or_deleted_and_can_be_reversed(): void
    {
        $ledger = app(LedgerService::class);

        $tx = $ledger->post('cod_collected', [
            ['account' => LedgerService::ACC_DRIVER_CASH_HELD, 'direction' => 'debit', 'amount_piasters' => 35000],
            ['account' => LedgerService::ACC_MERCHANT_PAYABLE, 'direction' => 'credit', 'amount_piasters' => 27000],
            ['account' => LedgerService::ACC_COMMISSION_REVENUE, 'direction' => 'credit', 'amount_piasters' => 3000],
            ['account' => LedgerService::ACC_DELIVERY_REVENUE, 'direction' => 'credit', 'amount_piasters' => 5000],
        ], idempotencyKey: 'test-immutability-1');

        $entry = LedgerEntry::query()->where('ledger_transaction_id', $tx->id)->firstOrFail();

        $updateFailed = false;
        try {
            $tx->update(['event_type' => 'tampered']);
        } catch (LogicException) {
            $updateFailed = true;
        }
        $this->assertTrue($updateFailed);

        $deleteFailed = false;
        try {
            $entry->delete();
        } catch (LogicException) {
            $deleteFailed = true;
        }
        $this->assertTrue($deleteFailed);

        $ledger->reverse($tx, 'Test reversal', $this->admin);
        $this->assertSame(0, $ledger->accountBalancePiasters(LedgerService::ACC_DRIVER_CASH_HELD));
        $this->assertTrue($ledger->trialBalance()['is_balanced']);
        $this->assertSame(2, LedgerTransaction::count());
    }

    public function test_shortage_partial_and_surplus_handoffs_and_receipt_isolation(): void
    {
        $ledger = app(LedgerService::class);
        $reconService = app(DriverReconciliationService::class);

        // Seed COD collection: 350 EGP (300 merch + 50 delivery, 10% comm = 30, merch net = 270)
        $tx = DeliveryTransaction::create([
            'order_id' => $this->order->id,
            'suborder_id' => $this->suborder->id,
            'driver_id' => $this->driver->id,
            'gross_delivery_cost' => 50.00,
            'customer_contribution' => 50.00,
            'driver_compensation' => 60.00,
            'cash_collected' => 350.00,
            'cash_handed_over' => 0.00,
            'expected_cod_piasters' => 35000,
            'actual_cod_piasters' => 35000,
            'reconciliation_status' => 'pending',
            'handoff_status' => 'outstanding',
        ]);

        $ledger->post('cod_collected', [
            ['account' => LedgerService::ACC_DRIVER_CASH_HELD, 'direction' => 'debit', 'amount_piasters' => 35000],
            ['account' => LedgerService::ACC_MERCHANT_PAYABLE, 'direction' => 'credit', 'amount_piasters' => 27000],
            ['account' => LedgerService::ACC_COMMISSION_REVENUE, 'direction' => 'credit', 'amount_piasters' => 3000],
            ['account' => LedgerService::ACC_DELIVERY_REVENUE, 'direction' => 'credit', 'amount_piasters' => 5000],
        ], sourceType: DeliveryTransaction::class, sourceId: $tx->id);

        // Shortage requires reason
        $missingReason = false;
        try {
            $reconService->confirmCashHandoff(
                driver: $this->driver,
                admin: $this->admin,
                periodStart: now()->subDay(),
                periodEnd: now()->addDay(),
                actualReceivedPiasters: 30000,
                handoffType: 'shortage',
            );
        } catch (ValidationException) {
            $missingReason = true;
        }
        $this->assertTrue($missingReason);

        // Record shortage: 300 EGP received, 50 EGP stays outstanding, open discrepancy created
        $rec1 = $reconService->confirmCashHandoff(
            driver: $this->driver,
            admin: $this->admin,
            periodStart: now()->subDay(),
            periodEnd: now()->addDay(),
            actualReceivedPiasters: 30000,
            handoffType: 'shortage',
            discrepancyReason: 'Driver short 50 EGP',
        );

        $this->assertSame('partially_reconciled', $rec1->status);
        $this->assertSame('partial', $tx->fresh()->handoff_status);
        $this->assertSame(5000, $tx->fresh()->outstandingPiasters());
        $this->assertSame(1, FinancialDiscrepancy::where('type', 'cash_shortage')->where('status', 'open')->count());
        $this->assertSame(30000, $ledger->accountBalancePiasters(LedgerService::ACC_SHAABYATI_CASH_ON_HAND));
        $this->assertSame(5000, $ledger->accountBalancePiasters(LedgerService::ACC_DRIVER_CASH_HELD));
        $this->assertTrue($ledger->trialBalance()['is_balanced']);

        // Second handoff settles remaining 50 EGP with 20 EGP surplus (70 EGP received)
        $rec2 = $reconService->confirmCashHandoff(
            driver: $this->driver,
            admin: $this->admin,
            periodStart: now()->subDay(),
            periodEnd: now()->addDay(),
            actualReceivedPiasters: 7000,
            handoffType: 'surplus',
            notes: 'Driver gave 70 EGP instead of 50 EGP',
        );

        $this->assertSame('completed', $rec2->status);
        $this->assertSame('settled', $tx->fresh()->handoff_status);
        $this->assertSame(0, $tx->fresh()->outstandingPiasters());
        $this->assertSame(2000, $ledger->accountBalancePiasters(LedgerService::ACC_CASH_SURPLUS_SUSPENSE));
        $this->assertSame(0, $ledger->accountBalancePiasters(LedgerService::ACC_DRIVER_CASH_HELD));
        $this->assertTrue($ledger->reconciliationReport()['is_driver_cash_matched']);
        $this->assertTrue($ledger->trialBalance()['is_balanced']);

        // Owning driver can fetch receipt; another driver gets 403
        $this->actingAs($this->driverUser, 'sanctum')
            ->getJson("/api/v1/driver/reconciliation/{$rec2->public_id}/receipt")
            ->assertOk()
            ->assertJsonPath('data.receipt_reference', $rec2->receipt_reference);

        $otherUser = User::factory()->create(['phone' => '+201099988877']);
        $otherUser->assignRole('driver');
        Driver::create([
            'user_id' => $otherUser->id,
            'name_ar' => 'سائق آخر',
            'national_id' => '29901019998877',
            'phone' => '+201099988877',
            'license_number' => 'LIC-OTHER',
            'verification_status' => DriverVerificationStatus::Verified,
            'account_status' => DriverAccountStatus::Active,
        ]);

        $this->actingAs($otherUser, 'sanctum')
            ->getJson("/api/v1/driver/reconciliation/{$rec2->public_id}/receipt")
            ->assertForbidden();
    }

    public function test_auto_settlement_created_on_driver_handoff_and_one_click_cash_handout(): void
    {
        $ledger = app(LedgerService::class);
        $reconService = app(DriverReconciliationService::class);

        $tx = DeliveryTransaction::create([
            'order_id' => $this->order->id,
            'suborder_id' => $this->suborder->id,
            'driver_id' => $this->driver->id,
            'gross_delivery_cost' => 50.00,
            'customer_contribution' => 50.00,
            'driver_compensation' => 60.00,
            'cash_collected' => 350.00,
            'cash_handed_over' => 0.00,
            'expected_cod_piasters' => 35000,
            'actual_cod_piasters' => 35000,
            'reconciliation_status' => 'pending',
            'handoff_status' => 'outstanding',
        ]);

        $merchantLedger = MerchantFinancialLedger::create([
            'merchant_id' => $this->suborder->merchant_id,
            'store_id' => $this->suborder->store_id,
            'suborder_id' => $this->suborder->id,
            'entry_type' => LedgerEntryType::OrderCredit,
            'payment_method' => 'cash_on_delivery',
            'gross_amount' => 300.00,
            'commission_rate' => 10.00,
            'commission_amount' => 30.00,
            'net_merchant_amount' => 270.00,
            'running_balance_net' => 270.00,
        ]);

        $ledger->post('cod_collected', [
            ['account' => LedgerService::ACC_DRIVER_CASH_HELD, 'direction' => 'debit', 'amount_piasters' => 35000],
            ['account' => LedgerService::ACC_MERCHANT_PAYABLE, 'direction' => 'credit', 'amount_piasters' => 27000],
            ['account' => LedgerService::ACC_COMMISSION_REVENUE, 'direction' => 'credit', 'amount_piasters' => 3000],
            ['account' => LedgerService::ACC_DELIVERY_REVENUE, 'direction' => 'credit', 'amount_piasters' => 5000],
        ], sourceType: DeliveryTransaction::class, sourceId: $tx->id);

        // Partial/shortage handoff must NOT auto-create a settlement yet
        $reconService->confirmCashHandoff(
            driver: $this->driver,
            admin: $this->admin,
            periodStart: now()->subDay(),
            periodEnd: now()->addDay(),
            actualReceivedPiasters: 20000,
            handoffType: 'shortage',
            discrepancyReason: 'Partial cash received',
        );

        $this->assertSame(0, Settlement::count());
        $this->assertNull($merchantLedger->fresh()->settlement_id);

        // Settling the remaining 150 EGP must NOT auto-create a settlement (weekly Thursday policy);
        // the ledger entry becomes eligible for generateWeeklyBatches().
        $reconService->confirmCashHandoff(
            driver: $this->driver,
            admin: $this->admin,
            periodStart: now()->subDay(),
            periodEnd: now()->addDay(),
            actualReceivedPiasters: 15000,
            handoffType: 'exact',
        );

        $this->assertSame(0, Settlement::count());
        $this->assertSame('settled', $tx->fresh()->handoff_status);
        $this->assertNull($merchantLedger->fresh()->settlement_id);

        // Create a settlement batch via createBatch() for the settled suborder and confirm one-click cash handout
        $settlement = app(SettlementService::class)->createBatch(
            merchant: $this->suborder->merchant,
            periodStart: now()->subDay(),
            periodEnd: now()->addDay(),
            admin: $this->admin,
        );
        $this->assertSame('pending_approval', $settlement->status);
        $this->assertSame('270.0000', (string) $settlement->net_payout);
        $this->assertSame($settlement->id, $merchantLedger->fresh()->settlement_id);

        // Admin settlements index renders weekly controls
        $this->actingAs($this->admin)
            ->get(route('admin.settlements.index'))
            ->assertOk()
            ->assertSee('Generate Weekly Batches')
            ->assertSee('Payout Suspension')
            ->assertSee('Payout Holidays');

        // Admin detail page shows one-click payout form
        $this->actingAs($this->admin)
            ->get(route('admin.settlements.show', $settlement))
            ->assertOk()
            ->assertSee('Confirm Merchant Payout');

        // One-click cash handout reconciles directly and posts balanced ledger entries
        $this->actingAs($this->admin)
            ->post(route('admin.settlements.cash-handout', $settlement), [
                'payout_method' => 'cash',
                'notes' => 'Handed cash to merchant in person',
            ])
            ->assertRedirect();

        $settlement->refresh();
        $this->assertSame('reconciled', $settlement->status);
        $this->assertNotNull($settlement->approved_at);
        $this->assertNotNull($settlement->processed_at);
        $this->assertNotNull($settlement->reconciled_at);
        $this->assertSame(0, $ledger->accountBalancePiasters(LedgerService::ACC_MERCHANT_PAYABLE));
        $this->assertSame(8000, $ledger->accountBalancePiasters(LedgerService::ACC_SHAABYATI_CASH_ON_HAND));
        $this->assertTrue($ledger->trialBalance()['is_balanced']);
    }

    public function test_driver_compensation_payout_is_separate_and_admin_ledger_resolves_discrepancies(): void
    {
        $ledger = app(LedgerService::class);
        $reconService = app(DriverReconciliationService::class);

        $tx = DeliveryTransaction::create([
            'order_id' => $this->order->id,
            'suborder_id' => $this->suborder->id,
            'driver_id' => $this->driver->id,
            'gross_delivery_cost' => 50.00,
            'customer_contribution' => 50.00,
            'driver_compensation' => 60.00,
            'cash_collected' => 350.00,
            'cash_handed_over' => 0.00,
            'expected_cod_piasters' => 35000,
            'actual_cod_piasters' => 35000,
            'reconciliation_status' => 'pending',
            'handoff_status' => 'outstanding',
        ]);

        // Book COD collected + driver comp earned
        $ledger->post('cod_collected', [
            ['account' => LedgerService::ACC_DRIVER_CASH_HELD, 'direction' => 'debit', 'amount_piasters' => 35000],
            ['account' => LedgerService::ACC_MERCHANT_PAYABLE, 'direction' => 'credit', 'amount_piasters' => 27000],
            ['account' => LedgerService::ACC_COMMISSION_REVENUE, 'direction' => 'credit', 'amount_piasters' => 3000],
            ['account' => LedgerService::ACC_DELIVERY_REVENUE, 'direction' => 'credit', 'amount_piasters' => 5000],
        ], sourceType: DeliveryTransaction::class, sourceId: $tx->id);

        $ledger->post('driver_comp_earned', [
            ['account' => LedgerService::ACC_DELIVERY_EXPENSE, 'direction' => 'debit', 'amount_piasters' => 6000],
            ['account' => LedgerService::ACC_DRIVER_PAYABLE, 'direction' => 'credit', 'amount_piasters' => 6000],
        ], sourceType: DeliveryTransaction::class, sourceId: $tx->id);

        // Shortage handoff creates an open discrepancy
        $reconService->confirmCashHandoff(
            driver: $this->driver,
            admin: $this->admin,
            periodStart: now()->subDay(),
            periodEnd: now()->addDay(),
            actualReceivedPiasters: 30000,
            handoffType: 'shortage',
            discrepancyReason: 'Short 50 EGP',
        );

        $discrepancy = FinancialDiscrepancy::query()->firstOrFail();
        $this->assertSame('open', $discrepancy->status);

        // Admin ledger returns HTML for browser and JSON for API
        $this->actingAs($this->admin)
            ->get(route('admin.finance.ledger'))
            ->assertOk()
            ->assertSee('BALANCED')
            ->assertSee('Short 50 EGP');

        $this->actingAs($this->admin)
            ->getJson(route('admin.finance.ledger'))
            ->assertOk()
            ->assertJsonPath('data.trial_balance.is_balanced', true);

        // Resolving discrepancy no longer crashes with undefined $settledSuborderIds
        $this->actingAs($this->admin)
            ->post(route('admin.finance.discrepancies.resolve', $discrepancy), [
                'resolution_notes' => 'Driver repaid shortfall',
            ])
            ->assertRedirect();

        $this->assertSame('resolved', $discrepancy->fresh()->status);

        // Pay driver compensation separately from COD cash
        $this->actingAs($this->admin)
            ->post(route('admin.drivers.pay-compensation', $this->driver), [
                'payout_method' => 'cash',
                'notes' => 'Paid separately in cash',
            ])
            ->assertRedirect();

        $this->assertSame('reconciled', $tx->fresh()->reconciliation_status);
        $this->assertSame(0, $ledger->accountBalancePiasters(LedgerService::ACC_DRIVER_PAYABLE));
        $this->assertSame(24000, $ledger->accountBalancePiasters(LedgerService::ACC_SHAABYATI_CASH_ON_HAND));
        $this->assertTrue($ledger->trialBalance()['is_balanced']);
    }

    public function test_audit_regressions_record_adjustment_separate_handoff_and_negative_ledger_line(): void
    {
        $ledger = app(LedgerService::class);
        $reconService = app(DriverReconciliationService::class);

        $tx = DeliveryTransaction::create([
            'order_id' => $this->order->id,
            'suborder_id' => $this->suborder->id,
            'driver_id' => $this->driver->id,
            'gross_delivery_cost' => 50.00,
            'customer_contribution' => 50.00,
            'driver_compensation' => 60.00,
            'cash_collected' => 350.00,
            'cash_handed_over' => 0.00,
            'expected_cod_piasters' => 35000,
            'actual_cod_piasters' => 35000,
            'reconciliation_status' => 'pending',
            'handoff_status' => 'outstanding',
        ]);

        // #1 recordAdjustment() no longer crashes with undefined $settledSuborderIds
        $adjusted = $reconService->recordAdjustment($tx, $this->admin, 65.00, 350.00, 0.00, 5.00, 'Extra wait bonus');
        $this->assertSame('65.0000', (string) $adjusted->driver_compensation);

        // #3 negative ledger line throws instead of being silently dropped
        $negFailed = false;
        try {
            $ledger->post('bad_neg', [
                ['account' => LedgerService::ACC_DRIVER_CASH_HELD, 'direction' => 'debit', 'amount_piasters' => -500],
                ['account' => LedgerService::ACC_MERCHANT_PAYABLE, 'direction' => 'credit', 'amount_piasters' => 500],
            ]);
        } catch (InvalidArgumentException) {
            $negFailed = true;
        }
        $this->assertTrue($negFailed);

        // #4 manual exact handoff rejects mismatched cash
        $exactRejected = false;
        try {
            $reconService->confirmCashHandoff(
                driver: $this->driver,
                admin: $this->admin,
                periodStart: now()->subDay(),
                periodEnd: now()->addDay(),
                actualReceivedPiasters: 30000,
                handoffType: 'exact',
            );
        } catch (ValidationException) {
            $exactRejected = true;
        }
        $this->assertTrue($exactRejected);

        // #2 & #11 exact COD handoff settles cash ONLY; driver wages remain unpaid & payable
        $ledger->post('cod_collected', [
            ['account' => LedgerService::ACC_DRIVER_CASH_HELD, 'direction' => 'debit', 'amount_piasters' => 35000],
            ['account' => LedgerService::ACC_MERCHANT_PAYABLE, 'direction' => 'credit', 'amount_piasters' => 27000],
            ['account' => LedgerService::ACC_COMMISSION_REVENUE, 'direction' => 'credit', 'amount_piasters' => 3000],
            ['account' => LedgerService::ACC_DELIVERY_REVENUE, 'direction' => 'credit', 'amount_piasters' => 5000],
        ], sourceType: DeliveryTransaction::class, sourceId: $tx->id);

        $ledger->post('driver_comp_earned', [
            ['account' => LedgerService::ACC_DELIVERY_EXPENSE, 'direction' => 'debit', 'amount_piasters' => 7000],
            ['account' => LedgerService::ACC_DRIVER_PAYABLE, 'direction' => 'credit', 'amount_piasters' => 7000],
        ], sourceType: DeliveryTransaction::class, sourceId: $tx->id);

        $reconService->confirmCashHandoff(
            driver: $this->driver,
            admin: $this->admin,
            periodStart: now()->subDay(),
            periodEnd: now()->addDay(),
            actualReceivedPiasters: 35000,
            handoffType: 'exact',
        );

        $tx->refresh();
        $this->assertSame('settled', $tx->handoff_status);
        $this->assertSame('pending', $tx->reconciliation_status);

        $this->actingAs($this->driverUser, 'sanctum')
            ->getJson('/api/v1/driver/earnings')
            ->assertOk()
            ->assertJsonPath('data.outstanding_cash_held', 0)
            ->assertJsonPath('data.pending_compensation', 70);

        $paid = $reconService->payDriverCompensation($this->driver, $this->admin, 'cash');
        $this->assertSame(7000, $paid['amount_piasters']);
        $this->assertSame('reconciled', $tx->fresh()->reconciliation_status);
        $this->assertSame(0, $ledger->accountBalancePiasters(LedgerService::ACC_DRIVER_PAYABLE));
        $this->assertTrue($ledger->trialBalance()['is_balanced']);
    }
}
