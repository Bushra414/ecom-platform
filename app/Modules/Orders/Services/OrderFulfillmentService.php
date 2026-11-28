<?php

namespace App\Modules\Orders\Services;

use App\Models\User;
use App\Modules\Listings\Models\InventoryMovement;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Enums\LedgerEntryType;
use App\Modules\Orders\Models\MerchantFinancialLedger;
use App\Modules\Orders\Models\PlatformCommissionConfig;
use App\Modules\Orders\Models\RefundRequest;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Models\SuborderStatusHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderFulfillmentService
{
    /**
     * Transition suborder status with actor tracking.
     */
    public function transitionStatus(
        Suborder $suborder,
        string $newStatus,
        User $actor,
        string $actorType = 'merchant',
        ?string $notes = null,
        ?string $ipAddress = null
    ): Suborder {
        return DB::transaction(function () use ($suborder, $newStatus, $actor, $actorType, $notes, $ipAddress): Suborder {
            $suborder = Suborder::query()->whereKey($suborder->id)->lockForUpdate()->firstOrFail();
            $oldStatus = $suborder->status;

            if ($oldStatus === $newStatus) {
                return $suborder->fresh(['statusHistory', 'financialLedgers', 'store', 'order']);
            }

            if (in_array($oldStatus, ['cancelled', 'refunded', 'delivered', 'completed'], true)) {
                throw ValidationException::withMessages([
                    'status' => ["Cannot transition suborder from terminal status '{$oldStatus}' to '{$newStatus}'."],
                ]);
            }

            // Disallow jumping directly to 'delivered' or 'completed' without OTP verification
            if (in_array($newStatus, ['delivered', 'completed'], true) && empty($suborder->delivery_otp_verified_at)) {
                throw ValidationException::withMessages([
                    'otp' => ['Cannot mark as delivered without valid customer delivery OTP verification.'],
                ]);
            }

            // If transitioning to out_for_delivery / ready_for_pickup, generate delivery OTP if not already generated
            if (in_array($newStatus, ['out_for_delivery', 'handed_to_courier', 'ready_for_pickup'], true) && empty($suborder->delivery_otp)) {
                $suborder->generateDeliveryOtp();
            }

            $suborder->update([
                'status' => $newStatus,
            ]);

            // Restore inventory if merchant/admin cancels an active suborder
            if ($newStatus === 'cancelled') {
                $suborder->loadMissing('items');
                foreach ($suborder->items as $item) {
                    if ($item->listing_id === null) {
                        continue;
                    }
                    $listing = Listing::query()->whereKey($item->listing_id)->lockForUpdate()->first();
                    if ($listing !== null) {
                        $before = (int) $listing->stock_quantity;
                        $after = $before + (int) $item->quantity;
                        $listing->update(['stock_quantity' => $after]);

                        InventoryMovement::create([
                            'listing_id' => $listing->id,
                            'store_id' => $suborder->store_id,
                            'merchant_id' => $suborder->merchant_id,
                            'user_id' => $actor->id,
                            'change_type' => 'release',
                            'quantity_before' => $before,
                            'quantity_delta' => (int) $item->quantity,
                            'quantity_after' => $after,
                            'reason' => "Merchant cancelled suborder {$suborder->suborder_number}",
                            'reference_id' => $suborder->public_id,
                            'reference_type' => 'suborder',
                        ]);
                    }
                }
            }

            // Immutable history logging
            SuborderStatusHistory::create([
                'suborder_id' => $suborder->id,
                'from_status' => $oldStatus,
                'to_status' => $newStatus,
                'actor_id' => $actor->id,
                'actor_type' => $actorType,
                'notes' => $notes,
                'ip_address' => $ipAddress,
                'created_at' => now(),
            ]);

            // If transitioning to delivered or completed, calculate and record platform commission ledger!
            if (in_array($newStatus, ['delivered', 'completed'], true)) {
                $this->recordPlatformCommission($suborder);
            }

            $suborder->order?->recalculateStatusFromSuborders();

            return $suborder->fresh(['statusHistory', 'financialLedgers', 'store', 'order']);
        });
    }

    /**
     * Verify customer Delivery OTP and transition to 'delivered'.
     */
    public function verifyDeliveryOtpAndComplete(
        Suborder $suborder,
        string $otp,
        User $actor,
        ?string $notes = null,
        ?string $ipAddress = null
    ): Suborder {
        $suborder->refresh();

        if (! $suborder->verifyDeliveryOtp($otp)) {
            throw ValidationException::withMessages([
                'delivery_otp' => ['رمز التحقق (OTP) غير صحيح أو منتهي الصلاحية.'],
            ]);
        }

        return $this->transitionStatus(
            $suborder,
            'delivered',
            $actor,
            'merchant',
            $notes ?? 'Customer delivery OTP verified successfully at physical handover.',
            $ipAddress
        );
    }

    /**
     * Record Platform Commission in immutable financial ledger.
     */
    public function recordPlatformCommission(Suborder $suborder): void
    {
        // Acquire row-level lock on merchant before idempotency check to serialize concurrent commission bookings
        Merchant::query()->where('id', $suborder->merchant_id)->lockForUpdate()->first();

        // Check if commission for this suborder was already recorded (idempotency guard)
        $alreadyRecorded = MerchantFinancialLedger::where('suborder_id', $suborder->id)
            ->whereIn('entry_type', [LedgerEntryType::OrderCredit, LedgerEntryType::CommissionObligation])
            ->exists();

        if ($alreadyRecorded) {
            return;
        }

        $suborder->loadMissing('order');

        $rate = $this->resolveCommissionRate($suborder);
        $gross = (float) $suborder->subtotal > 0
            ? (float) $suborder->subtotal
            : max(0.0, (float) $suborder->total_amount - (float) $suborder->shipping_fee);
        $commissionAmount = round($gross * ($rate / 100), 4);
        $netMerchant = round($gross - $commissionAmount, 4);

        $paymentMethod = $suborder->order?->payment_method ?? 'cash_on_delivery';

        // Retrieve last running balances for merchant
        $lastLedger = MerchantFinancialLedger::where('merchant_id', $suborder->merchant_id)->latest('id')->first();
        $currentRunningNet = $lastLedger ? (float) $lastLedger->running_balance_net : 0.0;
        $currentRunningCodDebt = $lastLedger ? (float) $lastLedger->running_balance_cod_debt : 0.0;

        if ($paymentMethod === 'cash_on_delivery' || $paymentMethod === 'cash_in_store') {
            // For COD: Merchant collects full cash directly. Platform commission is an outstanding debt owed to platform.
            $newRunningCodDebt = $currentRunningCodDebt + $commissionAmount;

            MerchantFinancialLedger::create([
                'merchant_id' => $suborder->merchant_id,
                'store_id' => $suborder->store_id,
                'suborder_id' => $suborder->id,
                'entry_type' => LedgerEntryType::CommissionObligation,
                'payment_method' => $paymentMethod,
                'gross_amount' => $gross,
                'commission_rate' => $rate,
                'commission_amount' => $commissionAmount,
                'net_merchant_amount' => $netMerchant,
                'running_balance_net' => $currentRunningNet,
                'running_balance_cod_debt' => $newRunningCodDebt,
                'description_ar' => "عمولة المنصة مستحقة ({$rate}%) عن طلب دفع عند الاستلام رقم {$suborder->suborder_number}",
                'description_en' => "Platform commission obligation ({$rate}%) for COD order {$suborder->suborder_number}",
                'reference_id' => $suborder->suborder_number,
            ]);
        } else {
            // Online Payment: Platform collected customer payment. Merchant is credited with net earnings.
            $newRunningNet = $currentRunningNet + $netMerchant;

            MerchantFinancialLedger::create([
                'merchant_id' => $suborder->merchant_id,
                'store_id' => $suborder->store_id,
                'suborder_id' => $suborder->id,
                'entry_type' => LedgerEntryType::OrderCredit,
                'payment_method' => $paymentMethod,
                'gross_amount' => $gross,
                'commission_rate' => $rate,
                'commission_amount' => $commissionAmount,
                'net_merchant_amount' => $netMerchant,
                'running_balance_net' => $newRunningNet,
                'running_balance_cod_debt' => $currentRunningCodDebt,
                'description_ar' => "استحقاق مبيعات إلكترونية صافي بعد خصم عمولة المنصة ({$rate}%) عن طلب رقم {$suborder->suborder_number}",
                'description_en' => "Net online payout credit after platform commission ({$rate}%) for order {$suborder->suborder_number}",
                'reference_id' => $suborder->suborder_number,
            ]);
        }
    }

    /**
     * Resolve hierarchical commission rate (Merchant Override -> Store Override -> Global Default).
     */
    public function resolveCommissionRate(Suborder $suborder): float
    {
        // 1. Store specific override
        $storeConfig = PlatformCommissionConfig::where('scope_type', 'store')
            ->where('scope_id', $suborder->store_id)
            ->where('is_active', true)
            ->first();

        if ($storeConfig) {
            return (float) $storeConfig->percentage_rate;
        }

        // 2. Merchant specific override
        $merchantConfig = PlatformCommissionConfig::where('scope_type', 'merchant')
            ->where('scope_id', $suborder->merchant_id)
            ->where('is_active', true)
            ->first();

        if ($merchantConfig) {
            return (float) $merchantConfig->percentage_rate;
        }

        // 3. Global platform rate
        $globalConfig = PlatformCommissionConfig::where('scope_type', 'global')
            ->where('is_active', true)
            ->first();

        return $globalConfig ? (float) $globalConfig->percentage_rate : 5.00;
    }

    /**
     * Handle Merchant Response to Customer Refund/Dispute Claim.
     */
    public function respondToDispute(
        RefundRequest $refundRequest,
        string $response, // 'accepted' | 'contested'
        ?string $notes = null,
        ?array $evidenceMedia = null
    ): RefundRequest {
        return DB::transaction(function () use ($refundRequest, $response, $notes, $evidenceMedia): RefundRequest {
            $refundRequest = RefundRequest::query()->whereKey($refundRequest->id)->lockForUpdate()->firstOrFail();

            if ($refundRequest->merchant_response !== 'pending' || in_array($refundRequest->status, ['approved', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'refund' => ['This dispute has already been resolved or responded to.'],
                ]);
            }

            $refundRequest->update([
                'merchant_response' => $response,
                'merchant_notes' => $notes,
                'merchant_evidence_media' => $evidenceMedia,
                'contested_at' => ($response === 'contested') ? now() : null,
            ]);

            if ($response === 'accepted') {
                $refundRequest->update(['status' => 'approved', 'reviewed_at' => now()]);

                // Create reversing ledger entries if order was previously completed
                $suborder = $refundRequest->suborder;
                if ($suborder) {
                    $this->reverseCommissionForRefund($refundRequest, $suborder);
                }
            }

            return $refundRequest->fresh(['suborder', 'merchant']);
        });
    }

    /**
     * Reverse financial ledger entries upon approved refund.
     */
    protected function reverseCommissionForRefund(RefundRequest $refundRequest, Suborder $suborder): void
    {
        // Acquire row-level lock on merchant to strictly serialize ledger updates and prevent balance race conditions
        Merchant::query()->where('id', $suborder->merchant_id)->lockForUpdate()->first();

        $alreadyReversed = MerchantFinancialLedger::where('refund_request_id', $refundRequest->id)
            ->whereIn('entry_type', [LedgerEntryType::CommissionReversal, LedgerEntryType::RefundDebit])
            ->exists();

        if ($alreadyReversed) {
            return;
        }

        $lastLedger = MerchantFinancialLedger::where('merchant_id', $suborder->merchant_id)->latest('id')->first();
        $currentRunningNet = $lastLedger ? (float) $lastLedger->running_balance_net : 0.0;
        $currentRunningCodDebt = $lastLedger ? (float) $lastLedger->running_balance_cod_debt : 0.0;

        $refundAmount = (float) $refundRequest->amount;
        $commissionableBase = (float) $suborder->subtotal > 0
            ? min($refundAmount, (float) $suborder->subtotal)
            : $refundAmount;
        $rate = $this->resolveCommissionRate($suborder);
        $commissionReversed = round($commissionableBase * ($rate / 100), 4);
        $netReversed = round($commissionableBase - $commissionReversed, 4);

        $paymentMethod = $suborder->order?->payment_method ?? 'cash_on_delivery';

        if (in_array($paymentMethod, ['cash_on_delivery', 'cash_in_store'], true)) {
            // Reversing cash collection order: reduce merchant's cash commission debt to platform.
            $newRunningCodDebt = max(0, $currentRunningCodDebt - $commissionReversed);

            MerchantFinancialLedger::create([
                'merchant_id' => $suborder->merchant_id,
                'store_id' => $suborder->store_id,
                'suborder_id' => $suborder->id,
                'refund_request_id' => $refundRequest->id,
                'entry_type' => LedgerEntryType::CommissionReversal,
                'payment_method' => $paymentMethod,
                'gross_amount' => $refundAmount,
                'commission_rate' => $rate,
                'commission_amount' => -$commissionReversed,
                'net_merchant_amount' => -$netReversed,
                'running_balance_net' => $currentRunningNet,
                'running_balance_cod_debt' => $newRunningCodDebt,
                'description_ar' => "عكس وإلغاء عمولة منصة لمرتجع الطلب {$suborder->suborder_number}",
                'description_en' => "Reversal of platform commission for refunded order {$suborder->suborder_number}",
                'reference_id' => $refundRequest->public_id,
            ]);
        } else {
            // Reversing Online payment: Deduct net payable from merchant balance
            $newRunningNet = $currentRunningNet - $netReversed;

            MerchantFinancialLedger::create([
                'merchant_id' => $suborder->merchant_id,
                'store_id' => $suborder->store_id,
                'suborder_id' => $suborder->id,
                'refund_request_id' => $refundRequest->id,
                'entry_type' => LedgerEntryType::RefundDebit,
                'payment_method' => $paymentMethod,
                'gross_amount' => $refundAmount,
                'commission_rate' => $rate,
                'commission_amount' => -$commissionReversed,
                'net_merchant_amount' => -$netReversed,
                'running_balance_net' => $newRunningNet,
                'running_balance_cod_debt' => $currentRunningCodDebt,
                'description_ar' => "خصم قيمة المرتجع من مستحقات المتجر للطلب {$suborder->suborder_number}",
                'description_en' => "Refund debit from merchant balance for order {$suborder->suborder_number}",
                'reference_id' => $refundRequest->public_id,
            ]);
        }
    }
}
