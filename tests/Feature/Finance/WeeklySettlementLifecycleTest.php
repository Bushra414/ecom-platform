<?php

namespace Tests\Feature\Finance;

use App\Models\User;
use App\Modules\Delivery\Models\DeliveryTransaction;
use App\Modules\Merchants\Actions\CreateMerchant;
use App\Modules\Merchants\Data\CreateMerchantData;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Enums\LedgerEntryType;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentMethod;
use App\Modules\Orders\Models\MerchantFinancialLedger;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\PayoutHoliday;
use App\Modules\Orders\Models\Settlement;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Services\SettlementScheduleService;
use App\Modules\Orders\Services\SettlementService;
use App\Modules\Stores\Enums\StoreStatus;
use App\Modules\Stores\Enums\StoreVerificationStatus;
use App\Modules\Stores\Enums\StoreVisibility;
use App\Modules\Stores\Models\Market;
use App\Modules\Stores\Models\Store;
use App\Notifications\SettlementLifecycleNotification;
use Database\Seeders\GeographyAndMarketSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WeeklySettlementLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $merchantUser;

    private Merchant $merchant;

    private Store $store;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, GeographyAndMarketSeeder::class]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('super_admin');

        $this->merchantUser = User::factory()->create();
        $this->merchant = app(CreateMerchant::class)->execute($this->merchantUser, new CreateMerchantData(
            displayName: 'Cairo Tech Merchant',
            businessType: BusinessType::Retail,
        ));
        $this->merchant->update(['status' => 'active']);

        $market = Market::query()->firstOrFail();
        $this->store = Store::create([
            'merchant_id' => $this->merchant->id,
            'market_id' => $market->id,
            'name_ar' => 'فرع العتبة',
            'name_en' => 'Ataba Branch',
            'slug' => 'ataba-'.uniqid(),
            'status' => StoreStatus::Active,
            'visibility' => StoreVisibility::Public,
            'verification_status' => StoreVerificationStatus::Verified,
        ]);

        $this->customer = User::factory()->create();
    }

    private function createLedgerEntry(
        PaymentMethod $paymentMethod,
        string $fulfillmentType,
        string $suborderStatus,
        float $gross,
        Carbon $createdAtUtc,
        ?string $handoffStatus = null,
    ): MerchantFinancialLedger {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'status' => OrderStatus::Confirmed,
            'payment_method' => $paymentMethod,
            'subtotal' => $gross,
            'shipping_fee' => 0,
            'total_amount' => $gross,
            'shipping_address' => 'Cairo, Egypt',
        ]);

        $suborder = Suborder::create([
            'order_id' => $order->id,
            'merchant_id' => $this->merchant->id,
            'store_id' => $this->store->id,
            'status' => $suborderStatus,
            'fulfillment_type' => $fulfillmentType,
            'subtotal' => $gross,
            'shipping_fee' => 0,
            'total_amount' => $gross,
        ]);

        if ($handoffStatus !== null) {
            DeliveryTransaction::create([
                'order_id' => $order->id,
                'suborder_id' => $suborder->id,
                'gross_delivery_cost' => 0,
                'customer_contribution' => 0,
                'driver_compensation' => 40,
                'cash_collected' => $gross,
                'cash_handed_over' => $handoffStatus === 'settled' ? $gross : 0,
                'expected_cod_piasters' => (int) round($gross * 100),
                'actual_cod_piasters' => (int) round($gross * 100),
                'reconciliation_status' => 'pending',
                'handoff_status' => $handoffStatus,
            ]);
        }

        $commission = round($gross * 0.10, 4);
        $net = round($gross - $commission, 4);

        $entry = MerchantFinancialLedger::create([
            'merchant_id' => $this->merchant->id,
            'store_id' => $this->store->id,
            'suborder_id' => $suborder->id,
            'entry_type' => LedgerEntryType::OrderCredit,
            'payment_method' => $paymentMethod->value,
            'gross_amount' => $gross,
            'commission_rate' => 10.00,
            'commission_amount' => $commission,
            'net_merchant_amount' => $net,
            'running_balance_net' => $net,
        ]);

        $entry->forceFill(['created_at' => $createdAtUtc, 'updated_at' => $createdAtUtc])->saveQuietly();

        return $entry->fresh();
    }

    public function test_weekly_generation_enforces_cod_handoff_gate_cairo_cutoff_and_idempotency(): void
    {
        Notification::fake();

        // Thursday 2026-12-17 08:00 Cairo -> period is Fri 2026-12-11 00:00 Cairo .. Wed 2026-12-16 23:59:59 Cairo
        $thursdayRef = Carbon::parse('2026-12-17 08:00:00', 'Africa/Cairo');

        // 1. Friday 00:00 Cairo (included) - courier COD settled
        $friCairoUtc = Carbon::parse('2026-12-11 00:00:00', 'Africa/Cairo')->utc();
        $e1 = $this->createLedgerEntry(PaymentMethod::CashOnDelivery, 'courier_delivery', 'delivered', 100.00, $friCairoUtc, 'settled');

        // 2. Wednesday 23:59:59 Cairo (included) - tiny amount (no minimum payout threshold)
        $wedCairoUtc = Carbon::parse('2026-12-16 23:59:59', 'Africa/Cairo')->utc();
        $e2 = $this->createLedgerEntry(PaymentMethod::CashOnDelivery, 'courier_delivery', 'completed', 2.00, $wedCairoUtc, 'settled');

        // 3. Unsettled courier COD (MUST be excluded)
        $eUnsettled = $this->createLedgerEntry(PaymentMethod::CashOnDelivery, 'courier_delivery', 'delivered', 500.00, $friCairoUtc->copy()->addHours(2), 'outstanding');

        // 4. Partially handed-over courier COD (MUST be excluded)
        $ePartial = $this->createLedgerEntry(PaymentMethod::CashOnDelivery, 'courier_delivery', 'delivered', 300.00, $friCairoUtc->copy()->addHours(3), 'partial');

        // 5. Disputed suborder (MUST be excluded)
        $eDisputed = $this->createLedgerEntry(PaymentMethod::CashOnDelivery, 'courier_delivery', 'disputed', 400.00, $friCairoUtc->copy()->addHours(4), 'settled');

        // 6. Thursday 00:00 Cairo (MUST be excluded from previous Fri-Wed window)
        $thuUtc = Carbon::parse('2026-12-17 00:00:00', 'Africa/Cairo')->utc();
        $eThu = $this->createLedgerEntry(PaymentMethod::CashOnDelivery, 'courier_delivery', 'delivered', 200.00, $thuUtc, 'settled');

        $service = app(SettlementService::class);
        $run1 = $service->generateWeeklyBatches($thursdayRef, $this->admin);

        $this->assertCount(1, $run1['generated']);
        $settlement = $run1['generated']->first();
        $this->assertSame('2026-12-11_2026-12-16', $settlement->period_key);
        $this->assertSame('2026-12-17', $settlement->scheduled_for->toDateString());
        $this->assertSame('102.0000', (string) $settlement->gross_sales);
        $this->assertSame('91.8000', (string) $settlement->net_payout);
        $this->assertSame('pending_approval', $settlement->status);

        $this->assertSame($settlement->id, $e1->fresh()->settlement_id);
        $this->assertSame($settlement->id, $e2->fresh()->settlement_id);
        $this->assertNull($eUnsettled->fresh()->settlement_id);
        $this->assertNull($ePartial->fresh()->settlement_id);
        $this->assertNull($eDisputed->fresh()->settlement_id);
        $this->assertNull($eThu->fresh()->settlement_id);

        // Second run is strictly idempotent (no duplicate batch, no duplicate notification)
        $run2 = $service->generateWeeklyBatches($thursdayRef, $this->admin);
        $this->assertCount(0, $run2['generated']);
        $this->assertSame(1, Settlement::count());

        Notification::assertSentToTimes($this->merchantUser, SettlementLifecycleNotification::class, 1);
    }

    public function test_holiday_deferral_suspension_payout_failure_retry_and_encrypted_preferences(): void
    {
        Notification::fake();

        // Merchant updates payout preferences via API (encrypted at rest, masked in response)
        $this->actingAs($this->merchantUser, 'sanctum')
            ->patchJson("/api/v1/merchant/businesses/{$this->merchant->public_id}/payout-preferences", [
                'preferred_payout_method' => 'instapay',
                'instapay_identifier' => 'cairoshop@instapay',
            ])
            ->assertOk()
            ->assertJsonPath('data.preferred_payout_method', 'instapay')
            ->assertJsonMissing(['instapay_identifier' => 'cairoshop@instapay']);

        $this->assertStringNotContainsString(
            'cairoshop@instapay',
            (string) $this->merchant->fresh()->getRawOriginal('payout_instapay_encrypted')
        );

        // Configure consecutive holidays on Thu 2026-12-17 and Fri 2026-12-18 -> shifts payout to Sat 2026-12-19
        PayoutHoliday::create(['date' => '2026-12-17', 'name_en' => 'Holiday 1', 'name_ar' => 'إجازة 1']);
        PayoutHoliday::create(['date' => '2026-12-18', 'name_en' => 'Holiday 2', 'name_ar' => 'إجازة 2']);

        $wedUtc = Carbon::parse('2026-12-16 15:00:00', 'Africa/Cairo')->utc();
        $entry = $this->createLedgerEntry(PaymentMethod::CashOnDelivery, 'courier_delivery', 'delivered', 200.00, $wedUtc, 'settled');

        $service = app(SettlementService::class);
        $result = $service->generateWeeklyBatches(Carbon::parse('2026-12-17 08:00:00', 'Africa/Cairo'), $this->admin);
        $settlement = $result['generated']->firstOrFail();

        $this->assertSame('2026-12-19', $settlement->scheduled_for->toDateString());
        $this->assertSame('instapay', $settlement->payout_method);
        $this->assertSame('ca***@instapay', $settlement->payout_destination_snapshot);

        // Changing merchant preference later must NOT mutate the existing settlement snapshot
        $this->merchant->update(['preferred_payout_method' => 'cash']);
        $this->assertSame('instapay', $settlement->fresh()->payout_method);
        $this->assertSame('ca***@instapay', $settlement->fresh()->payout_destination_snapshot);

        // Hold & release
        $held = $service->hold($settlement, $this->admin, 'Verify invoice');
        $this->assertSame('on_hold', $held->status);
        $released = $service->releaseHold($held, $this->admin);
        $this->assertSame('approved', $released->status);

        // Failed payout preserves claimed ledger entries and increments attempt_count
        $failed = $service->markFailed($released, $this->admin, 'InstaPay timeout', 'instapay');
        $this->assertSame('failed', $failed->status);
        $this->assertSame(1, $failed->attempt_count);
        $this->assertSame($settlement->id, $entry->fresh()->settlement_id);

        // Suspend instapay -> attempting payout is blocked
        $schedule = app(SettlementScheduleService::class);
        $schedule->suspend($this->admin, false, ['instapay'], 'InstaPay maintenance');
        $this->assertTrue($schedule->isMethodSuspended('instapay'));

        // Resume -> retry succeeds and records 2nd attempt
        $schedule->resume($this->admin, 'Maintenance complete');
        $paid = $service->confirmCashHandout($failed, $this->admin, 'instapay', 'IP-998877');
        $this->assertSame('reconciled', $paid->status);
        $this->assertSame(2, $paid->attempt_count);
        $this->assertCount(2, $paid->payoutAttempts);
    }
}
