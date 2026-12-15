<?php

namespace App\Modules\Negotiations\Services;

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Negotiations\Enums\NegotiationStatus;
use App\Modules\Negotiations\Events\NegotiationMessageSent;
use App\Modules\Negotiations\Events\NegotiationUpdated;
use App\Modules\Negotiations\Models\Negotiation;
use App\Modules\Negotiations\Models\NegotiationMessage;
use App\Modules\Negotiations\Models\NegotiationOffer;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Suborder;
use App\Modules\Orders\Models\SuborderStatusHistory;
use App\Notifications\NegotiationActivityNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NegotiationService
{
    public const OFFER_EXPIRY_HOURS = 48;

    /**
     * List negotiations belonging to a customer with recent context preloaded.
     */
    public function listForCustomer(User $customer, ?string $status = null, int $perPage = 20): LengthAwarePaginator
    {
        return Negotiation::query()
            ->forCustomer($customer)
            ->when($status !== null && $status !== '' && $status !== 'all', fn ($q) => $q->where('status', $status))
            ->with($this->defaultRelations())
            ->latest('updated_at')
            ->paginate($perPage);
    }

    /**
     * List negotiations belonging to a merchant business.
     */
    public function listForMerchant(Merchant $merchant, ?string $status = null, int $perPage = 20): LengthAwarePaginator
    {
        return Negotiation::query()
            ->forMerchant($merchant)
            ->when($status !== null && $status !== '' && $status !== 'all', fn ($q) => $q->where('status', $status))
            ->with($this->defaultRelations())
            ->latest('updated_at')
            ->paginate($perPage);
    }

    /**
     * Load a single negotiation thread authorized for either customer or merchant actor.
     */
    public function loadForActor(string $publicId, User $actor, string $actorRole = 'customer'): Negotiation
    {
        $negotiation = Negotiation::query()
            ->where('public_id', $publicId)
            ->with($this->defaultRelations())
            ->firstOrFail();

        $this->authorizeParticipant($negotiation, $actor, $actorRole);
        $this->syncExpiryIfNeeded($negotiation);

        return $negotiation;
    }

    /**
     * Start a post-checkout price-adjustment negotiation on an open pending suborder before merchant confirmation.
     *
     * @param  array<string, mixed>  $payload
     */
    public function startForCustomer(User $customer, array $payload): Negotiation
    {
        return DB::transaction(function () use ($customer, $payload): Negotiation {
            [$order, $suborder] = $this->resolvePendingSuborderForCustomer($customer, $payload);
            $store = $suborder->store()->firstOrFail();

            $existingOpen = Negotiation::query()
                ->where('customer_id', $customer->id)
                ->where('suborder_id', $suborder->id)
                ->whereIn('status', [NegotiationStatus::Pending->value, NegotiationStatus::Countered->value])
                ->lockForUpdate()
                ->first();

            if ($existingOpen !== null) {
                $rawProposed = $payload['proposed_total'] ?? $payload['proposed_unit_price'] ?? null;
                if ($rawProposed !== null && (float) $rawProposed > 0) {
                    return $this->submitOffer($customer, 'customer', $existingOpen, [
                        'offered_total' => (float) $rawProposed,
                        'note' => trim((string) ($payload['message'] ?? '')) ?: null,
                    ]);
                }

                $body = trim((string) ($payload['message'] ?? ''));
                if ($body !== '') {
                    $this->postMessage($customer, 'customer', $existingOpen, ['body' => $body]);
                }

                return $existingOpen->fresh($this->defaultRelations());
            }

            $attachedOrder = $this->resolveCustomerOrder($customer, $payload['attached_order_id'] ?? null) ?? $order;
            $attachedSuborder = $this->resolveCustomerSuborder($customer, $payload['attached_suborder_id'] ?? null, $store->id) ?? $suborder;
            $attachedListing = $this->resolveStoreListing($store->id, $payload['attached_listing_id'] ?? null);

            $rawProposed = $payload['proposed_total'] ?? $payload['proposed_unit_price'] ?? null;
            $proposedTotal = $rawProposed !== null ? round((float) $rawProposed, 2) : null;

            if ($proposedTotal !== null && $proposedTotal <= 0) {
                throw ValidationException::withMessages([
                    'proposed_total' => [app()->getLocale() === 'ar'
                        ? 'يجب أن يكون المبلغ المقترح أكبر من صفر.'
                        : 'Proposed total price must be greater than zero.'],
                ]);
            }

            $originalSubtotal = round((float) $suborder->subtotal, 2);
            $totalQuantity = max(1, (int) $suborder->items()->sum('quantity'));
            $firstItem = $suborder->items()->first();

            $negotiation = Negotiation::create([
                'customer_id' => $customer->id,
                'merchant_id' => $store->merchant_id,
                'store_id' => $store->id,
                'order_id' => $order->id,
                'suborder_id' => $suborder->id,
                'listing_id' => $firstItem?->listing_id,
                'product_id' => $firstItem?->listing?->variant?->product_id,
                'product_variant_id' => $firstItem?->product_variant_id,
                'quantity' => $totalQuantity,
                'original_unit_price' => $originalSubtotal,
                'proposed_unit_price' => $proposedTotal,
                'status' => NegotiationStatus::Pending,
                'last_offer_by' => $proposedTotal !== null ? 'customer' : null,
                'expires_at' => $proposedTotal !== null ? now()->addHours(self::OFFER_EXPIRY_HOURS) : null,
            ]);

            if ($proposedTotal !== null) {
                NegotiationOffer::create([
                    'negotiation_id' => $negotiation->id,
                    'sender_id' => $customer->id,
                    'sender_role' => 'customer',
                    'listing_id' => $firstItem?->listing_id,
                    'offered_unit_price' => $proposedTotal,
                    'quantity' => $totalQuantity,
                    'status' => 'active',
                    'note' => trim((string) ($payload['message'] ?? '')) ?: null,
                ]);
            }

            $messageBody = trim((string) ($payload['message'] ?? ''));
            if ($messageBody === '' && $proposedTotal !== null) {
                $messageBody = app()->getLocale() === 'ar'
                    ? "طلب تعديل سعر الطلب #{$suborder->suborder_number} إلى {$proposedTotal} ج.م بدلاً من {$originalSubtotal} ج.م."
                    : "Requested price adjustment on #{$suborder->suborder_number} to {$proposedTotal} EGP (from {$originalSubtotal} EGP).";
            } elseif ($messageBody === '') {
                $messageBody = app()->getLocale() === 'ar'
                    ? "استفسار بخصوص الطلب #{$suborder->suborder_number}"
                    : "Inquiry regarding order #{$suborder->suborder_number}";
            }

            $msg = NegotiationMessage::create([
                'negotiation_id' => $negotiation->id,
                'sender_id' => $customer->id,
                'sender_role' => 'customer',
                'body' => $messageBody,
                'attached_order_id' => $attachedOrder->id,
                'attached_suborder_id' => $attachedSuborder->id,
                'attached_listing_id' => $attachedListing?->id,
            ]);

            $fresh = $negotiation->fresh($this->defaultRelations());
            $this->notifyMerchant(
                $fresh,
                'started',
                'Order Price Adjustment Request',
                'طلب تعديل سعر على طلب جديد',
                "{$customer->name} started a price request on order #{$suborder->suborder_number}.",
                "بدأ {$customer->name} طلب تعديل سعر على الطلب #{$suborder->suborder_number}."
            );
            $this->broadcastChange($fresh, $msg);

            return $fresh;
        });
    }

    /**
     * Send a message inside a negotiation thread, with optional dragged order/suborder/listing attachments.
     *
     * @param  array<string, mixed>  $payload
     */
    public function postMessage(User $actor, string $actorRole, Negotiation $negotiation, array $payload): NegotiationMessage
    {
        $this->authorizeParticipant($negotiation, $actor, $actorRole);

        return DB::transaction(function () use ($actor, $actorRole, $negotiation, $payload): NegotiationMessage {
            $locked = Negotiation::query()->whereKey($negotiation->id)->lockForUpdate()->firstOrFail();
            $this->ensureInteractable($locked);
            $customer = $locked->customer()->firstOrFail();

            $attachedOrder = $this->resolveCustomerOrder($customer, $payload['attached_order_id'] ?? null);
            $attachedSuborder = $this->resolveCustomerSuborder($customer, $payload['attached_suborder_id'] ?? null, $locked->store_id);
            $attachedListing = $this->resolveStoreListing($locked->store_id, $payload['attached_listing_id'] ?? null);

            $message = NegotiationMessage::create([
                'negotiation_id' => $locked->id,
                'sender_id' => $actor->id,
                'sender_role' => $actorRole,
                'body' => trim((string) $payload['body']),
                'attached_order_id' => $attachedOrder?->id,
                'attached_suborder_id' => $attachedSuborder?->id,
                'attached_listing_id' => $attachedListing?->id,
            ]);

            $locked->touch();

            $fresh = $locked->fresh($this->defaultRelations());
            if ($actorRole === 'customer') {
                $this->notifyMerchant(
                    $fresh,
                    'message',
                    'New Order Chat Message',
                    'رسالة جديدة في محادثة الطلب',
                    "{$actor->name}: {$message->body}",
                    "{$actor->name}: {$message->body}"
                );
            } else {
                $this->notifyCustomer(
                    $fresh,
                    'message',
                    'Store Reply on Your Order',
                    'رد جديد من المتجر على طلبك',
                    "{$fresh->store?->name_en}: {$message->body}",
                    "{$fresh->store?->name_ar}: {$message->body}"
                );
            }

            $freshMessage = $message->fresh(['sender', 'attachedOrder', 'attachedSuborder', 'attachedListing.media', 'attachedListing.variant.product']);
            $this->broadcastChange($fresh, $freshMessage);

            return $freshMessage;
        });
    }

    /**
     * Submit an offer or counter-offer for the placed pending suborder total.
     *
     * @param  array<string, mixed>  $payload
     */
    public function submitOffer(User $actor, string $actorRole, Negotiation $negotiation, array $payload): Negotiation
    {
        $this->authorizeParticipant($negotiation, $actor, $actorRole);

        return DB::transaction(function () use ($actor, $actorRole, $negotiation, $payload): Negotiation {
            $locked = Negotiation::query()->whereKey($negotiation->id)->lockForUpdate()->firstOrFail();
            $this->ensureOpenAndPendingSuborder($locked);

            $offeredTotal = round((float) ($payload['offered_total'] ?? $payload['offered_unit_price'] ?? 0), 2);
            if ($offeredTotal <= 0) {
                throw ValidationException::withMessages([
                    'offered_total' => [app()->getLocale() === 'ar'
                        ? 'المبلغ المعروض يجب أن يكون أكبر من صفر.'
                        : 'Offered total price must be greater than zero.'],
                ]);
            }

            $hasPriorOffer = NegotiationOffer::query()->where('negotiation_id', $locked->id)->exists();

            NegotiationOffer::query()
                ->where('negotiation_id', $locked->id)
                ->where('status', 'active')
                ->update(['status' => 'superseded']);

            $note = trim((string) ($payload['note'] ?? '')) ?: null;

            NegotiationOffer::create([
                'negotiation_id' => $locked->id,
                'sender_id' => $actor->id,
                'sender_role' => $actorRole,
                'listing_id' => $locked->listing_id,
                'offered_unit_price' => $offeredTotal,
                'quantity' => $locked->quantity,
                'status' => 'active',
                'note' => $note,
            ]);

            $nextStatus = ($actorRole === 'merchant' || $hasPriorOffer)
                ? NegotiationStatus::Countered
                : NegotiationStatus::Pending;

            $locked->update([
                'proposed_unit_price' => $offeredTotal,
                'status' => $nextStatus,
                'last_offer_by' => $actorRole,
                'expires_at' => now()->addHours(self::OFFER_EXPIRY_HOURS),
            ]);

            $bodyEn = $note ?? "Proposed adjusted order total: {$offeredTotal} EGP";
            $bodyAr = $note ?? "عرض تعديل إجمالي الطلب إلى {$offeredTotal} ج.م";

            NegotiationMessage::create([
                'negotiation_id' => $locked->id,
                'sender_id' => $actor->id,
                'sender_role' => $actorRole,
                'body' => app()->getLocale() === 'ar' ? $bodyAr : $bodyEn,
                'attached_suborder_id' => $locked->suborder_id,
            ]);

            $fresh = $locked->fresh($this->defaultRelations());
            if ($actorRole === 'customer') {
                $this->notifyMerchant(
                    $fresh,
                    'offer',
                    'New Price Adjustment Offer',
                    'عرض تعديل سعر جديد',
                    "Customer proposed {$offeredTotal} EGP for shipment #{$fresh->suborder?->suborder_number}.",
                    "اقترح العميل مبلغ {$offeredTotal} ج.م للطلب #{$fresh->suborder?->suborder_number}."
                );
            } else {
                $this->notifyCustomer(
                    $fresh,
                    'counter_offer',
                    'Store Counter-Offer Received',
                    'عرض مقابل من المتجر',
                    "{$fresh->store?->name_en} offered {$offeredTotal} EGP for shipment #{$fresh->suborder?->suborder_number}.",
                    "قدم متجر {$fresh->store?->name_ar} عرضاً مقابلاً بقيمة {$offeredTotal} ج.م للطلب #{$fresh->suborder?->suborder_number}."
                );
            }

            $this->broadcastChange($fresh);

            return $fresh;
        });
    }

    /**
     * Accept the active counterparty offer and atomically re-price the pending Suborder & parent Order.
     */
    public function acceptOffer(User $actor, string $actorRole, Negotiation $negotiation): Negotiation
    {
        $this->authorizeParticipant($negotiation, $actor, $actorRole);

        return DB::transaction(function () use ($actor, $actorRole, $negotiation): Negotiation {
            $locked = Negotiation::query()->whereKey($negotiation->id)->lockForUpdate()->firstOrFail();
            $suborder = $this->ensureOpenAndPendingSuborder($locked);

            if ($locked->proposed_unit_price === null) {
                throw ValidationException::withMessages([
                    'negotiation' => [app()->getLocale() === 'ar'
                        ? 'لا يوجد عرض سعر نشط للقبول.'
                        : 'There is no active price offer to accept.'],
                ]);
            }

            if ($locked->last_offer_by === $actorRole) {
                throw ValidationException::withMessages([
                    'negotiation' => [app()->getLocale() === 'ar'
                        ? 'لا يمكنك قبول عرضك الخاص؛ انتظر رد الطرف الآخر.'
                        : 'You cannot accept your own offer; please wait for the other party to respond.'],
                ]);
            }

            $agreedSubtotal = round((float) $locked->proposed_unit_price, 2);
            $oldSubtotal = round((float) $suborder->subtotal, 2);
            $order = Order::query()->whereKey($suborder->order_id)->lockForUpdate()->firstOrFail();

            $this->applyAgreedSubtotalToSuborder($locked, $suborder, $order, $agreedSubtotal, $oldSubtotal, $actor, $actorRole);

            NegotiationOffer::query()
                ->where('negotiation_id', $locked->id)
                ->where('status', 'active')
                ->update(['status' => 'accepted']);

            $locked->update([
                'accepted_unit_price' => $agreedSubtotal,
                'status' => NegotiationStatus::Accepted,
                'accepted_at' => now(),
                'locked_at' => now(),
                'converted_order_id' => $order->id,
            ]);

            $formattedTotal = number_format($agreedSubtotal, 2);

            $acceptMsg = NegotiationMessage::create([
                'negotiation_id' => $locked->id,
                'sender_id' => $actor->id,
                'sender_role' => $actorRole,
                'body' => app()->getLocale() === 'ar'
                    ? "تم الاتفاق وتحديث إجمالي الطلب #{$suborder->suborder_number} إلى {$formattedTotal} ج.م."
                    : "Price agreed. Shipment #{$suborder->suborder_number} updated to {$formattedTotal} EGP.",
                'attached_suborder_id' => $suborder->id,
            ]);

            $fresh = $locked->fresh($this->defaultRelations());
            if ($actorRole === 'customer') {
                $this->notifyMerchant(
                    $fresh,
                    'accepted',
                    'Order Price Adjustment Agreed',
                    'تم الاتفاق على تعديل سعر الطلب',
                    "Customer accepted {$formattedTotal} EGP on shipment #{$suborder->suborder_number}.",
                    "وافق العميل على مبلغ {$formattedTotal} ج.م للطلب #{$suborder->suborder_number}."
                );
            } else {
                $this->notifyCustomer(
                    $fresh,
                    'accepted',
                    'Your Order Price Adjustment Was Accepted!',
                    'تمت الموافقة على تعديل سعر طلبك!',
                    "{$fresh->store?->name_en} updated shipment #{$suborder->suborder_number} to {$formattedTotal} EGP.",
                    "وافق متجر {$fresh->store?->name_ar} وتم تحديث الطلب #{$suborder->suborder_number} إلى {$formattedTotal} ج.م."
                );
            }
            $this->broadcastChange($fresh, $acceptMsg);

            return $fresh;
        });
    }

    /**
     * Reject the active negotiation offer.
     */
    public function rejectOffer(User $actor, string $actorRole, Negotiation $negotiation, ?string $reason = null): Negotiation
    {
        $this->authorizeParticipant($negotiation, $actor, $actorRole);

        return DB::transaction(function () use ($actor, $actorRole, $negotiation, $reason): Negotiation {
            $locked = Negotiation::query()->whereKey($negotiation->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->isOpen()) {
                throw ValidationException::withMessages([
                    'negotiation' => [app()->getLocale() === 'ar'
                        ? 'هذه المحادثة غير قابلة للرفض في حالتها الحالية.'
                        : 'This negotiation cannot be rejected in its current state.'],
                ]);
            }

            NegotiationOffer::query()
                ->where('negotiation_id', $locked->id)
                ->where('status', 'active')
                ->update(['status' => 'rejected']);

            $locked->update([
                'status' => NegotiationStatus::Rejected,
            ]);

            $body = trim((string) $reason) ?: (app()->getLocale() === 'ar' ? 'تم رفض العرض.' : 'Offer declined.');
            NegotiationMessage::create([
                'negotiation_id' => $locked->id,
                'sender_id' => $actor->id,
                'sender_role' => $actorRole,
                'body' => $body,
            ]);

            $fresh = $locked->fresh($this->defaultRelations());
            if ($actorRole === 'merchant') {
                $this->notifyCustomer(
                    $fresh,
                    'rejected',
                    'Price Adjustment Declined',
                    'تم رفض طلب تعديل السعر',
                    "{$fresh->store?->name_en} declined the price adjustment.",
                    "رفض متجر {$fresh->store?->name_ar} طلب تعديل السعر."
                );
            } else {
                $this->notifyMerchant(
                    $fresh,
                    'rejected',
                    'Customer Declined Counter-Offer',
                    'رفض العميل العرض المقابل',
                    "{$actor->name} declined the counter-offer.",
                    "رفض {$actor->name} العرض المقابل."
                );
            }
            $this->broadcastChange($fresh);

            return $fresh;
        });
    }

    private function broadcastChange(Negotiation $negotiation, ?NegotiationMessage $message = null): void
    {
        $negotiation->loadMissing('merchant');

        DB::afterCommit(function () use ($negotiation, $message): void {
            try {
                if ($message !== null) {
                    broadcast(new NegotiationMessageSent($negotiation, $message));
                }
                broadcast(new NegotiationUpdated($negotiation));
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }

    /**
     * Cancel an open negotiation owned by the customer.
     */
    public function cancel(User $customer, Negotiation $negotiation): Negotiation
    {
        $this->authorizeParticipant($negotiation, $customer, 'customer');

        if ($negotiation->status === NegotiationStatus::Accepted || $negotiation->status === NegotiationStatus::Converted) {
            throw ValidationException::withMessages([
                'negotiation' => [app()->getLocale() === 'ar'
                    ? 'تم تطبيق هذا الاتفاق على الطلب بالفعل.'
                    : 'This agreed adjustment has already been applied to your order.'],
            ]);
        }

        return DB::transaction(function () use ($negotiation): Negotiation {
            NegotiationOffer::query()
                ->where('negotiation_id', $negotiation->id)
                ->where('status', 'active')
                ->update(['status' => 'cancelled']);

            $negotiation->update(['status' => NegotiationStatus::Cancelled]);

            return $negotiation->fresh($this->defaultRelations());
        });
    }

    /**
     * Mark counterparty messages read for the viewing actor.
     */
    public function markMessagesRead(User $actor, string $actorRole, Negotiation $negotiation): void
    {
        $this->authorizeParticipant($negotiation, $actor, $actorRole);

        NegotiationMessage::query()
            ->where('negotiation_id', $negotiation->id)
            ->where('sender_role', '!=', $actorRole)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    /**
     * Validate that an accepted negotiation agreement applies cleanly to a listing + quantity at checkout.
     */
    public function validateAcceptedForCheckout(Negotiation $negotiation, User $customer, Listing $listing, int $quantity): Negotiation
    {
        throw ValidationException::withMessages([
            'negotiation' => [app()->getLocale() === 'ar'
                ? 'التفاوض على السعر متاح فقط بعد إتمام الطلب وقبل تأكيد المتجر.'
                : 'Price negotiation is only available after placing an order and before merchant confirmation.'],
        ]);
    }

    public function authorizeParticipant(Negotiation $negotiation, User $actor, string $actorRole): void
    {
        if ($actorRole === 'customer') {
            abort_if($negotiation->customer_id !== $actor->id, 404);

            return;
        }

        $isMember = $actor->merchantMemberships()
            ->where('merchant_id', $negotiation->merchant_id)
            ->where('status', 'active')
            ->exists();

        abort_unless($isMember, 404);
    }

    private function applyAgreedSubtotalToSuborder(
        Negotiation $negotiation,
        Suborder $suborder,
        Order $order,
        float $agreedSubtotal,
        float $oldSubtotal,
        User $actor,
        string $actorRole
    ): void {
        $items = $suborder->items()->orderBy('id')->get();
        $itemCount = $items->count();

        if ($itemCount > 0) {
            $currentSum = max(0.01, (float) $items->sum('total_price'));
            $remaining = $agreedSubtotal;

            foreach ($items as $idx => $item) {
                $isLast = $idx === ($itemCount - 1);
                $newItemTotal = $isLast
                    ? round(max(0.01, $remaining), 2)
                    : round($agreedSubtotal * ((float) $item->total_price / $currentSum), 2);
                $remaining = round($remaining - $newItemTotal, 2);

                $qty = max(1, (int) $item->quantity);
                $item->update([
                    'unit_price' => round($newItemTotal / $qty, 4),
                    'total_price' => $newItemTotal,
                    'negotiation_id' => $negotiation->id,
                    'pricing_source' => 'negotiated',
                ]);
            }
        }

        $suborder->update([
            'subtotal' => round($agreedSubtotal, 4),
            'total_amount' => round($agreedSubtotal + (float) $suborder->shipping_fee, 4),
        ]);

        $orderSubtotal = round((float) $order->suborders()->sum('subtotal'), 4);
        $order->update([
            'subtotal' => $orderSubtotal,
            'total_amount' => round($orderSubtotal + (float) $order->shipping_fee - (float) $order->discount_amount, 4),
        ]);

        SuborderStatusHistory::create([
            'suborder_id' => $suborder->id,
            'from_status' => 'pending',
            'to_status' => 'pending',
            'actor_id' => $actor->id,
            'actor_type' => $actorRole,
            'notes' => "Negotiated order subtotal adjusted from {$oldSubtotal} EGP to {$agreedSubtotal} EGP.",
            'created_at' => now(),
        ]);
    }

    private function syncExpiryIfNeeded(Negotiation $negotiation): void
    {
        if ($negotiation->isExpired() && $negotiation->status->isOpen()) {
            $negotiation->update(['status' => NegotiationStatus::Expired]);
        }
    }

    private function ensureOpenAndPendingSuborder(Negotiation $negotiation): Suborder
    {
        $this->syncExpiryIfNeeded($negotiation);

        if (! $negotiation->status->isOpen()) {
            throw ValidationException::withMessages([
                'negotiation' => [app()->getLocale() === 'ar'
                    ? 'تم إغلاق هذا التفاوض أو انتهت صلاحيته.'
                    : 'This negotiation has been closed or expired.'],
            ]);
        }

        $suborder = $negotiation->suborder_id !== null
            ? Suborder::query()->whereKey($negotiation->suborder_id)->with('items')->lockForUpdate()->first()
            : null;

        if ($suborder === null || $suborder->status !== 'pending') {
            $negotiation->update(['status' => NegotiationStatus::Expired]);

            throw ValidationException::withMessages([
                'negotiation' => [app()->getLocale() === 'ar'
                    ? 'لم يعد بالإمكان تعديل السعر بعد تأكيد المتجر للطلب.'
                    : 'Price adjustment is only allowed while the order is pending before merchant confirmation.'],
            ]);
        }

        return $suborder;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{0: Order, 1: Suborder}
     */
    private function resolvePendingSuborderForCustomer(User $customer, array $payload): array
    {
        $suborder = $this->resolveCustomerSuborder($customer, $payload['suborder_id'] ?? $payload['attached_suborder_id'] ?? null);
        $order = $this->resolveCustomerOrder($customer, $payload['order_id'] ?? $payload['attached_order_id'] ?? null);

        if ($suborder === null && $order !== null) {
            $storeId = null;
            if (! empty($payload['store_id'])) {
                $storeId = $order->suborders()
                    ->whereHas('store', fn ($q) => $q->where('public_id', (string) $payload['store_id']))
                    ->value('store_id');
            }

            $suborder = $order->suborders()
                ->when($storeId !== null, fn ($q) => $q->where('store_id', $storeId))
                ->where('status', 'pending')
                ->first()
                ?? $order->suborders()->when($storeId !== null, fn ($q) => $q->where('store_id', $storeId))->first();
        }

        if ($suborder === null) {
            throw ValidationException::withMessages([
                'suborder_id' => [app()->getLocale() === 'ar'
                    ? 'التفاوض متاح فقط على الطلبات القائمة قبل تأكيد المتجر.'
                    : 'Price negotiation is only available for an already-placed order before merchant confirmation.'],
            ]);
        }

        $order = $order ?? $suborder->order()->firstOrFail();

        if ($suborder->status !== 'pending') {
            throw ValidationException::withMessages([
                'suborder_id' => [app()->getLocale() === 'ar'
                    ? 'لا يمكن التفاوض على السعر بعد تأكيد المتجر للشحنة.'
                    : 'Price adjustment is only available while the shipment is pending before merchant confirmation.'],
            ]);
        }

        return [$order, $suborder];
    }

    private function resolveCustomerOrder(User $customer, mixed $orderPublicId): ?Order
    {
        if (empty($orderPublicId)) {
            return null;
        }

        return Order::query()
            ->ownedBy($customer)
            ->where(function ($q) use ($orderPublicId): void {
                $q->where('public_id', (string) $orderPublicId)
                    ->orWhere('order_number', (string) $orderPublicId);
            })
            ->firstOrFail();
    }

    private function resolveCustomerSuborder(User $customer, mixed $suborderPublicId, ?int $storeId = null): ?Suborder
    {
        if (empty($suborderPublicId)) {
            return null;
        }

        return Suborder::query()
            ->where('public_id', (string) $suborderPublicId)
            ->whereHas('order', fn ($q) => $q->where('customer_id', $customer->id))
            ->when($storeId !== null, fn ($q) => $q->where('store_id', $storeId))
            ->firstOrFail();
    }

    private function resolveStoreListing(int $storeId, mixed $listingPublicId): ?Listing
    {
        if (empty($listingPublicId)) {
            return null;
        }

        return Listing::query()
            ->where('public_id', (string) $listingPublicId)
            ->where('store_id', $storeId)
            ->with(['variant.product', 'discounts', 'media'])
            ->firstOrFail();
    }

    private function notifyCustomer(
        Negotiation $negotiation,
        string $action,
        string $titleEn,
        string $titleAr,
        string $bodyEn,
        string $bodyAr
    ): void {
        $customer = $negotiation->customer;
        if ($customer === null) {
            return;
        }

        DB::afterCommit(function () use ($customer, $negotiation, $action, $titleEn, $titleAr, $bodyEn, $bodyAr): void {
            $customer->notify(new NegotiationActivityNotification(
                $negotiation,
                $action,
                $titleEn,
                $titleAr,
                $bodyEn,
                $bodyAr,
                'customer',
            ));
        });
    }

    /**
     * Lock all negotiations attached to a confirmed suborder so they become read-only
     * for participants while remaining preserved for Admin dispute resolution.
     */
    public function lockForConfirmedSuborder(Suborder $suborder): void
    {
        $negotiations = Negotiation::query()
            ->where('suborder_id', $suborder->id)
            ->whereNull('locked_at')
            ->lockForUpdate()
            ->get();

        foreach ($negotiations as $negotiation) {
            $negotiation->update(['locked_at' => now()]);

            NegotiationMessage::create([
                'negotiation_id' => $negotiation->id,
                'sender_id' => $negotiation->customer_id,
                'sender_role' => 'system',
                'body' => app()->getLocale() === 'ar'
                    ? "تم تأكيد الشحنة #{$suborder->suborder_number}. تم إغلاق المحادثة وحفظها كمرجع لحماية الطرفين."
                    : "Shipment #{$suborder->suborder_number} has been confirmed. This chat is now read-only and archived for dispute protection.",
                'attached_suborder_id' => $suborder->id,
            ]);
        }
    }

    private function ensureInteractable(Negotiation $negotiation): void
    {
        $this->syncExpiryIfNeeded($negotiation);

        if (! $negotiation->isInteractable()) {
            throw ValidationException::withMessages([
                'negotiation' => [app()->getLocale() === 'ar'
                    ? 'تم إغلاق هذه المحادثة لأن السعر تم الاتفاق عليه أو تم تأكيد الطلب، وهي محفوظة للرجوع إليها في حالة النزاع.'
                    : 'This conversation is closed because the price was agreed or the order has been confirmed. It remains archived for dispute reference.'],
            ]);
        }
    }

    private function notifyMerchant(
        Negotiation $negotiation,
        string $action,
        string $titleEn,
        string $titleAr,
        string $bodyEn,
        string $bodyAr
    ): void {
        $merchant = $negotiation->merchant()->with('members.user')->first();
        if ($merchant === null) {
            return;
        }

        $recipients = $merchant->members
            ->where('status', 'active')
            ->pluck('user')
            ->filter()
            ->unique('id');

        DB::afterCommit(function () use ($recipients, $negotiation, $action, $titleEn, $titleAr, $bodyEn, $bodyAr): void {
            foreach ($recipients as $user) {
                $user->notify(new NegotiationActivityNotification(
                    $negotiation,
                    $action,
                    $titleEn,
                    $titleAr,
                    $bodyEn,
                    $bodyAr,
                    'merchant',
                ));
            }
        });
    }

    /**
     * @return array<int, string>
     */
    private function defaultRelations(): array
    {
        return [
            'customer:id,public_id,first_name,last_name',
            'store.market',
            'order',
            'suborder',
            'listing.media',
            'listing.variant.product',
            'product',
            'variant',
            'convertedOrder',
            'offers.sender:id,public_id,first_name,last_name',
            'offers.listing',
            'messages.sender:id,public_id,first_name,last_name',
            'messages.attachedOrder',
            'messages.attachedSuborder',
            'messages.attachedListing.media',
            'messages.attachedListing.variant.product',
        ];
    }
}
