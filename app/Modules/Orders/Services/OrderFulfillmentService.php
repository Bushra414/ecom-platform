<?php

namespace App\Modules\Orders\Services;

use App\Models\User;
use App\Modules\Delivery\Models\DeliveryAssignmentStop;
use App\Modules\Delivery\Services\DriverDispatchService;
use App\Modules\Listings\Models\InventoryMovement;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Negotiations\Services\NegotiationService;
use App\Modules\Orders\Enums\LedgerEntryType;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\WeightRange;
use App\Modules\Orders\Models\MerchantFinancialLedger;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\PlatformCommissionConfig;
use App\Modules\Orders\Models\RefundRequest;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Models\SuborderStatusHistory;
use App\Notifications\RefundStatusUpdated;
use App\Notifications\SuborderStatusUpdated;
use App\Services\Finance\LedgerService;
use App\Services\Finance\Money;
use App\Services\Settings\PlatformSettingsService;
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
        ?string $ipAddress = null,
        ?string $weightRange = null
    ): Suborder {
        return DB::transaction(function () use ($suborder, $newStatus, $actor, $actorType, $notes, $ipAddress, $weightRange): Suborder {
            $suborder = Suborder::query()->whereKey($suborder->id)->lockForUpdate()->firstOrFail();
            $oldStatus = $suborder->status;

            if ($oldStatus === $newStatus) {
                return $suborder->fresh(['statusHistory', 'financialLedgers', 'store', 'order']);
            }

            if (in_array($oldStatus, ['cancelled', 'rejected', 'refunded', 'delivered', 'completed'], true)) {
                throw ValidationException::withMessages([
                    'status' => ["Cannot transition suborder from terminal status '{$oldStatus}' to '{$newStatus}'."],
                ]);
            }

            if (in_array($newStatus, ['out_for_delivery', 'handed_to_courier'], true) && $suborder->fulfillment_type === 'store_pickup') {
                throw ValidationException::withMessages([
                    'status' => ['Out for delivery is not valid for store pickup shipments. Use ready_for_pickup instead.'],
                ]);
            }

            $stageRank = [
                'pending' => 0,
                'confirmed' => 1,
                'in_preparation' => 2,
                'preparing' => 2,
                'ready_for_pickup' => 3,
                'handed_to_courier' => 3,
                'out_for_delivery' => 3,
                'delivered' => 4,
                'completed' => 4,
            ];

            if (isset($stageRank[$oldStatus], $stageRank[$newStatus]) && $stageRank[$newStatus] < $stageRank[$oldStatus]) {
                throw ValidationException::withMessages([
                    'status' => ["Cannot revert suborder from '{$oldStatus}' back to '{$newStatus}'."],
                ]);
            }

            if ($newStatus === 'cancelled' && $actorType !== 'admin' && ($stageRank[$oldStatus] ?? 0) >= 3) {
                throw ValidationException::withMessages([
                    'status' => ['Cannot cancel shipment after dispatch or readiness for pickup.'],
                ]);
            }

            // Disallow jumping directly to 'delivered' or 'completed' without valid verification for the fulfillment type
            if (in_array($newStatus, ['delivered', 'completed'], true)) {
                $isVerified = $suborder->fulfillment_type === 'store_pickup'
                    ? ! empty($suborder->delivery_otp_verified_at)
                    : ! empty($suborder->order?->delivery_otp_verified_at)
                        || ($suborder->order === null && ! empty($suborder->delivery_otp_verified_at));

                if (! $isVerified) {
                    throw ValidationException::withMessages([
                        'otp' => ['Cannot mark as delivered without valid customer delivery OTP verification.'],
                    ]);
                }
            }

            // Apply merchant-selected parcel weight bracket on confirmation when provided
            $weightUpdate = [];
            if ($newStatus === 'confirmed' && $weightRange !== null && $weightRange !== '') {
                $rangeEnum = WeightRange::tryFrom($weightRange);
                if ($rangeEnum === null) {
                    throw ValidationException::withMessages([
                        'weight_range' => ['Invalid parcel weight bracket selected.'],
                    ]);
                }

                $maxWeightKg = app(PlatformSettingsService::class)->getFloat('delivery.max_weight_kg', 20.00);
                if ($suborder->fulfillment_type === 'courier_delivery' && $rangeEnum->exceedsCourierLimit($maxWeightKg)) {
                    throw ValidationException::withMessages([
                        'weight_range' => [app()->getLocale() === 'ar'
                            ? "نطاق الوزن المختار يتجاوز الحد الأقصى للتوصيل ({$maxWeightKg} كجم). يجب تقسيم الشحنة أو تحويلها للاستلام من الفرع."
                            : "Selected parcel weight exceeds the {$maxWeightKg} kg courier limit. Please split the shipment or arrange store pickup."],
                    ]);
                }

                $weightUpdate = [
                    'weight_range' => $rangeEnum->value,
                    'estimated_weight_kg' => $rangeEnum->estimatedKg(),
                ];
            }

            // Store pickup orders verify handover per suborder; courier orders use the single parent Order delivery OTP.
            if ($suborder->fulfillment_type === 'store_pickup' && $newStatus === 'ready_for_pickup' && ! $suborder->hasDeliveryOtp()) {
                $suborder->generateDeliveryOtp();
            }

            $suborder->update(array_merge([
                'status' => $newStatus,
            ], $weightUpdate));

            if ($newStatus === 'confirmed') {
                app(NegotiationService::class)->lockForConfirmedSuborder($suborder);
            }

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

            // Cancel any pending delivery stop for this suborder
            if ($newStatus === 'cancelled') {
                DeliveryAssignmentStop::query()
                    ->where('suborder_id', $suborder->id)
                    ->where('status', 'pending')
                    ->update(['status' => 'cancelled']);
            }

            // Lock parent Order before recalculating status to serialize concurrent merchant updates
            $lockedOrder = Order::query()->whereKey($suborder->order_id)->lockForUpdate()->first();
            $oldOrderStatus = $lockedOrder?->status instanceof OrderStatus
                ? $lockedOrder->status->value
                : (string) ($lockedOrder?->status ?? '');

            $lockedOrder?->recalculateStatusFromSuborders();
            $lockedOrder?->refresh();

            $newOrderStatus = $lockedOrder?->status instanceof OrderStatus
                ? $lockedOrder->status->value
                : (string) ($lockedOrder?->status ?? '');

            $becameReadyForDriver = $lockedOrder !== null
                && $oldOrderStatus !== OrderStatus::ReadyForPickup->value
                && $newOrderStatus === OrderStatus::ReadyForPickup->value;

            $freshSuborder = $suborder->fresh(['statusHistory', 'financialLedgers', 'store', 'order']);

            DB::afterCommit(function () use ($suborder, $oldStatus, $newStatus, $lockedOrder, $becameReadyForDriver): void {
                $notifiableSuborder = $suborder->fresh(['order.customer', 'store']);
                $customer = $notifiableSuborder?->order?->customer;
                if ($notifiableSuborder !== null && $customer !== null) {
                    $customer->notify(new SuborderStatusUpdated($notifiableSuborder, $oldStatus, $newStatus));
                }

                // Dispatch ONE unified parent-order assignment ONLY when ALL active courier suborders are ready.
                if ($becameReadyForDriver && $lockedOrder !== null) {
                    app(DriverDispatchService::class)->dispatchParentOrder($lockedOrder->fresh());
                }
            });

            return $freshSuborder;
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
        ?string $ipAddress = null,
        string $actorType = 'merchant'
    ): Suborder {
        $suborder->refresh();

        if ($actorType === 'merchant' && $suborder->fulfillment_type !== 'store_pickup') {
            throw ValidationException::withMessages([
                'fulfillment_type' => ['Only store pickup orders can be verified by the merchant.'],
            ]);
        }

        if (! $suborder->verifyDeliveryOtp($otp)) {
            throw ValidationException::withMessages([
                'delivery_otp' => ['رمز التحقق (OTP) غير صحيح أو منتهي الصلاحية.'],
            ]);
        }

        return $this->transitionStatus(
            $suborder,
            'delivered',
            $actor,
            $actorType,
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

        $rawPaymentMethod = $suborder->order?->payment_method;
        $paymentMethod = $rawPaymentMethod instanceof \BackedEnum
            ? (string) $rawPaymentMethod->value
            : (string) ($rawPaymentMethod ?? 'cash_on_delivery');

        // Retrieve last running balances for merchant
        $lastLedger = MerchantFinancialLedger::where('merchant_id', $suborder->merchant_id)->latest('id')->first();
        $currentRunningNet = $lastLedger ? (float) $lastLedger->running_balance_net : 0.0;
        $currentRunningCodDebt = $lastLedger ? (float) $lastLedger->running_balance_cod_debt : 0.0;

        // Only cash_in_store (store pickup paid at counter) is collected directly by the merchant.
        // Courier COD is collected by the driver and handed to Shaabyati admin, so platform owes merchant net.
        if ($paymentMethod === 'cash_in_store') {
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
                'description_ar' => "عمولة المنصة مستحقة ({$rate}%) عن طلب استلام من الفرع رقم {$suborder->suborder_number}",
                'description_en' => "Platform commission obligation ({$rate}%) for store-pickup order {$suborder->suborder_number}",
                'reference_id' => $suborder->suborder_number,
            ]);
        } else {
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
                'description_ar' => "استحقاق مبيعات صافي بعد خصم عمولة المنصة ({$rate}%) عن طلب رقم {$suborder->suborder_number}",
                'description_en' => "Net merchant payout credit after platform commission ({$rate}%) for order {$suborder->suborder_number}",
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

        // 3. Global platform rate (PlatformCommissionConfig -> PlatformSettingsService -> 10.00% default)
        $globalConfig = PlatformCommissionConfig::where('scope_type', 'global')
            ->where('is_active', true)
            ->latest('id')
            ->first();

        if ($globalConfig) {
            return (float) $globalConfig->percentage_rate;
        }

        return app(PlatformSettingsService::class)->getFloat('marketplace.commission_rate', 10.00);
    }

    /**
     * Handle Merchant Response to Customer Refund/Dispute Claim.
     *
     * @param  array<int, string>|null  $evidenceMedia
     */
    public function respondToDispute(
        RefundRequest $refundRequest,
        string $response, // 'accepted' | 'contested'
        ?string $notes = null,
        ?array $evidenceMedia = null,
        ?User $actor = null,
        bool $restockItems = false,
        ?string $ipAddress = null
    ): RefundRequest {
        if (! in_array($response, ['accepted', 'contested'], true)) {
            throw ValidationException::withMessages([
                'response' => ['Invalid dispute response.'],
            ]);
        }

        return DB::transaction(function () use ($refundRequest, $response, $notes, $evidenceMedia, $actor, $restockItems, $ipAddress): RefundRequest {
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
                'status' => $response === 'accepted' ? 'approved' : 'under_review',
                'reviewed_at' => $response === 'accepted' ? now() : null,
            ]);

            $suborder = $refundRequest->suborder()->lockForUpdate()->first();

            if ($response === 'contested') {
                if ($suborder && in_array($suborder->status, ['delivered', 'completed'], true)) {
                    $this->transitionDisputedSuborder($suborder, 'disputed', $actor, 'merchant', $notes ?: 'Merchant contested customer return claim.', $ipAddress);
                }
            } else {
                if ($suborder) {
                    $this->finalizeApprovedRefund($refundRequest, $suborder, $actor, 'merchant', $restockItems, $ipAddress);
                }
            }

            $freshRefund = $refundRequest->fresh(['suborder', 'merchant', 'customer', 'order']);

            DB::afterCommit(function () use ($freshRefund): void {
                if ($freshRefund?->customer) {
                    $freshRefund->customer->notify(new RefundStatusUpdated($freshRefund, 'merchant_responded'));
                }
            });

            return $freshRefund;
        });
    }

    /**
     * Admin arbitration decision on a refund / return claim.
     */
    public function adminDecideRefund(
        RefundRequest $refundRequest,
        User $admin,
        string $decision, // 'under_review' | 'approved' | 'rejected'
        ?string $adminNotes = null,
        bool $restockItems = false,
        ?string $ipAddress = null
    ): RefundRequest {
        if (! in_array($decision, ['under_review', 'approved', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'decision' => ['Invalid refund arbitration decision.'],
            ]);
        }

        return DB::transaction(function () use ($refundRequest, $admin, $decision, $adminNotes, $restockItems, $ipAddress): RefundRequest {
            $refundRequest = RefundRequest::query()->whereKey($refundRequest->id)->lockForUpdate()->firstOrFail();

            if (in_array($refundRequest->status, ['approved', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'refund' => ['This refund request has already been finalized.'],
                ]);
            }

            $refundRequest->update([
                'status' => $decision,
                'admin_notes' => $adminNotes ?: $refundRequest->admin_notes,
                'reviewed_by' => $admin->id,
                'reviewed_at' => $decision === 'under_review' ? null : now(),
            ]);

            $suborder = $refundRequest->suborder()->lockForUpdate()->first();

            if ($suborder) {
                if ($decision === 'under_review') {
                    if (in_array($suborder->status, ['delivered', 'completed'], true)) {
                        $this->transitionDisputedSuborder($suborder, 'disputed', $admin, 'admin', $adminNotes ?: 'Refund claim moved under admin review.', $ipAddress);
                    }
                } elseif ($decision === 'approved') {
                    $this->finalizeApprovedRefund($refundRequest, $suborder, $admin, 'admin', $restockItems, $ipAddress);
                } elseif ($decision === 'rejected' && $suborder->status === 'disputed') {
                    $this->transitionDisputedSuborder($suborder, 'delivered', $admin, 'admin', $adminNotes ?: 'Refund claim rejected by platform admin.', $ipAddress);
                }
            }

            $freshRefund = $refundRequest->fresh(['suborder', 'merchant', 'reviewer', 'customer', 'order']);

            DB::afterCommit(function () use ($freshRefund): void {
                if ($freshRefund?->customer) {
                    $freshRefund->customer->notify(new RefundStatusUpdated($freshRefund, 'admin_decided'));
                }
            });

            return $freshRefund;
        });
    }

    protected function finalizeApprovedRefund(
        RefundRequest $refundRequest,
        Suborder $suborder,
        ?User $actor,
        string $actorType,
        bool $restockItems,
        ?string $ipAddress
    ): void {
        $this->reverseCommissionForRefund($refundRequest, $suborder);

        if ($restockItems && $suborder->status !== 'cancelled') {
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
                        'user_id' => $actor?->id,
                        'change_type' => 'return',
                        'quantity_before' => $before,
                        'quantity_delta' => (int) $item->quantity,
                        'quantity_after' => $after,
                        'reason' => "Returned stock restocked for refund {$refundRequest->public_id}",
                        'reference_id' => $refundRequest->public_id,
                        'reference_type' => RefundRequest::class,
                    ]);
                }
            }
        }

        if ($suborder->status === 'cancelled') {
            return;
        }

        $approvedSum = (float) RefundRequest::query()
            ->where('suborder_id', $suborder->id)
            ->where('status', 'approved')
            ->sum('amount');

        if ($approvedSum >= ((float) $suborder->total_amount - 0.01)) {
            $this->transitionDisputedSuborder(
                $suborder,
                'refunded',
                $actor,
                $actorType,
                "Full refund approved ({$refundRequest->public_id}).",
                $ipAddress
            );
        } elseif ($suborder->status === 'disputed') {
            $this->transitionDisputedSuborder(
                $suborder,
                'delivered',
                $actor,
                $actorType,
                "Partial refund approved ({$refundRequest->public_id}).",
                $ipAddress
            );
        }
    }

    protected function transitionDisputedSuborder(
        Suborder $suborder,
        string $toStatus,
        ?User $actor,
        string $actorType,
        string $notes,
        ?string $ipAddress
    ): void {
        $fromStatus = $suborder->status;
        if ($fromStatus === $toStatus) {
            return;
        }

        $suborder->update(['status' => $toStatus]);

        SuborderStatusHistory::create([
            'suborder_id' => $suborder->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'actor_id' => $actor?->id,
            'actor_type' => $actorType,
            'notes' => $notes,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);

        $suborder->order?->recalculateStatusFromSuborders();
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

        $rawPaymentMethod = $suborder->order?->payment_method;
        $paymentMethod = $rawPaymentMethod instanceof \BackedEnum
            ? (string) $rawPaymentMethod->value
            : (string) ($rawPaymentMethod ?? 'cash_on_delivery');

        if ($paymentMethod === 'cash_in_store') {
            // Reversing store-pickup order: reduce merchant's cash commission debt to platform.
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
            // Reversing courier COD or online payment: deduct net payable from merchant balance & double-entry ledger.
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

            $commPiasters = Money::toPiasters($commissionReversed);
            $netPiasters = Money::toPiasters($netReversed);
            $basePiasters = $commPiasters + $netPiasters;

            if ($basePiasters > 0) {
                $lines = [];
                if ($netPiasters > 0) {
                    $lines[] = [
                        'account' => LedgerService::ACC_MERCHANT_PAYABLE,
                        'direction' => 'debit',
                        'amount_piasters' => $netPiasters,
                    ];
                }
                if ($commPiasters > 0) {
                    $lines[] = [
                        'account' => LedgerService::ACC_COMMISSION_REVENUE,
                        'direction' => 'debit',
                        'amount_piasters' => $commPiasters,
                    ];
                }
                $lines[] = [
                    'account' => LedgerService::ACC_REFUND_LIABILITY,
                    'direction' => 'credit',
                    'amount_piasters' => $basePiasters,
                ];

                app(LedgerService::class)->post(
                    eventType: 'refund_approved',
                    lines: $lines,
                    sourceType: RefundRequest::class,
                    sourceId: $refundRequest->id,
                    actor: null,
                    idempotencyKey: "refund_approved:{$refundRequest->id}",
                    metadata: [
                        'order_id' => $suborder->order_id,
                        'suborder_id' => $suborder->id,
                        'merchant_id' => $suborder->merchant_id,
                    ],
                );
            }
        }
    }
}
