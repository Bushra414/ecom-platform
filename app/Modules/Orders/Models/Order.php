<?php

namespace App\Modules\Orders\Models;

use App\Models\User;
use App\Modules\Delivery\Models\DeliverySubsidyRule;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'public_id',
        'order_number',
        'customer_id',
        'status',
        'payment_status',
        'payment_method',
        'subtotal',
        'shipping_fee',
        'delivery_distance_km',
        'gross_delivery_cost',
        'platform_delivery_subsidy',
        'customer_delivery_contribution',
        'applied_subsidy_rule_id',
        'delivery_pricing_snapshot_json',
        'discount_amount',
        'total_amount',
        'shipping_address',
        'customer_notes',
    ];

    protected $casts = [
        'status' => OrderStatus::class,
        'subtotal' => 'decimal:4',
        'shipping_fee' => 'decimal:4',
        'delivery_distance_km' => 'decimal:3',
        'gross_delivery_cost' => 'decimal:4',
        'platform_delivery_subsidy' => 'decimal:4',
        'customer_delivery_contribution' => 'decimal:4',
        'delivery_pricing_snapshot_json' => 'array',
        'discount_amount' => 'decimal:4',
        'total_amount' => 'decimal:4',
        'shipping_address' => 'array',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Order $order): void {
            if (empty($order->public_id)) {
                $order->public_id = (string) Str::ulid();
            }
            if (empty($order->order_number)) {
                $order->order_number = 'ORD-'.strtoupper(Str::random(8));
            }
            if (empty($order->status)) {
                $order->status = OrderStatus::Pending;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function appliedSubsidyRule(): BelongsTo
    {
        return $this->belongsTo(DeliverySubsidyRule::class, 'applied_subsidy_rule_id');
    }

    public function suborders(): HasMany
    {
        return $this->hasMany(Suborder::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function refundRequests(): HasMany
    {
        return $this->hasMany(RefundRequest::class);
    }

    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('customer_id', $user->id);
    }

    public function recalculateStatusFromSuborders(): void
    {
        $statuses = $this->suborders()->pluck('status')->all();

        if (empty($statuses)) {
            return;
        }

        $terminalCancelled = ['cancelled', 'rejected'];
        $terminalDone = ['delivered', 'completed', 'cancelled', 'rejected', 'refunded'];

        $nonCancelled = collect($statuses)->reject(fn (string $status): bool => in_array($status, $terminalCancelled, true));
        $paymentUpdates = [];

        if ($nonCancelled->isNotEmpty() && $nonCancelled->every(fn (string $status): bool => $status === 'refunded')) {
            $paymentUpdates['payment_status'] = 'refunded';
        } elseif ($nonCancelled->isNotEmpty() && $nonCancelled->every(fn (string $status): bool => in_array($status, ['delivered', 'completed'], true))) {
            if ($this->payment_status === 'pending') {
                $paymentUpdates['payment_status'] = 'paid';
            }
        }

        if (collect($statuses)->every(fn (string $status): bool => in_array($status, $terminalCancelled, true))) {
            $this->update(array_merge(['status' => OrderStatus::Cancelled], $paymentUpdates));

            return;
        }

        if (collect($statuses)->every(fn (string $status): bool => in_array($status, $terminalDone, true))) {
            $this->update(array_merge(['status' => OrderStatus::Completed], $paymentUpdates));

            return;
        }

        if (collect($statuses)->every(fn (string $status): bool => in_array($status, ['confirmed', ...$terminalCancelled], true))) {
            $this->update(array_merge(['status' => OrderStatus::Confirmed], $paymentUpdates));

            return;
        }

        if (collect($statuses)->contains(fn (string $status): bool => $status !== 'pending')) {
            $this->update(array_merge(['status' => OrderStatus::Processing], $paymentUpdates));

            return;
        }

        $this->update(array_merge(['status' => OrderStatus::Pending], $paymentUpdates));
    }

    public function statusLabel(): string
    {
        if ($this->status instanceof OrderStatus) {
            return $this->status->label();
        }

        $enum = OrderStatus::tryFrom((string) $this->status);
        if ($enum !== null) {
            return $enum->label();
        }

        return app()->getLocale() === 'ar'
            ? (string) $this->status
            : ucfirst((string) $this->status);
    }

    public function statusBadgeClasses(): string
    {
        if ($this->status instanceof OrderStatus) {
            return $this->status->badgeClasses();
        }

        $enum = OrderStatus::tryFrom((string) $this->status);

        return $enum?->badgeClasses() ?? OrderStatus::Pending->badgeClasses();
    }

    public function paymentMethodLabel(): string
    {
        $enum = PaymentMethod::tryFrom((string) $this->payment_method);

        if ($enum !== null) {
            return $enum->label();
        }

        return ucfirst(str_replace('_', ' ', (string) $this->payment_method));
    }

    /**
     * Summarize the highest-priority return/refund claim across the order for UI badges.
     *
     * @return array{status: string, label: string, badge_classes: string, icon: string, amount: float, count: int}|null
     */
    public function refundSummaryBadge(?string $locale = null): ?array
    {
        $refunds = $this->relationLoaded('refundRequests')
            ? $this->refundRequests
            : ($this->relationLoaded('suborders') && $this->suborders->every(fn (Suborder $sub): bool => $sub->relationLoaded('refundRequests'))
                ? $this->suborders->flatMap->refundRequests
                : $this->refundRequests()->get());

        if ($refunds->isEmpty()) {
            return null;
        }

        $priority = ['under_review' => 1, 'pending' => 2, 'approved' => 3, 'rejected' => 4];

        /** @var RefundRequest $primary */
        $primary = $refunds->sortBy(fn (RefundRequest $refund): int => $priority[$refund->status] ?? 99)->first();

        $amount = match ($primary->status) {
            'approved' => (float) $refunds->where('status', 'approved')->sum('amount'),
            'pending', 'under_review' => (float) $refunds->whereIn('status', ['pending', 'under_review'])->sum('amount'),
            default => (float) $primary->amount,
        };

        return [
            'status' => $primary->status,
            'label' => $primary->statusLabel($locale),
            'badge_classes' => $primary->statusBadgeClasses(),
            'icon' => $primary->statusIcon(),
            'amount' => round($amount, 2),
            'count' => $refunds->count(),
        ];
    }
}
