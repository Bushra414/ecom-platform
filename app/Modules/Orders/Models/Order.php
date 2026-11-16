<?php

namespace App\Modules\Orders\Models;

use App\Models\User;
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
        'discount_amount',
        'total_amount',
        'shipping_address',
        'customer_notes',
    ];

    protected $casts = [
        'subtotal' => 'decimal:4',
        'shipping_fee' => 'decimal:4',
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

        if (collect($statuses)->every(fn (string $status): bool => in_array($status, $terminalCancelled, true))) {
            $this->update(['status' => 'cancelled']);

            return;
        }

        if (collect($statuses)->every(fn (string $status): bool => in_array($status, $terminalDone, true))) {
            $this->update(['status' => 'completed']);

            return;
        }

        if (collect($statuses)->every(fn (string $status): bool => in_array($status, ['confirmed', ...$terminalCancelled], true))) {
            $this->update(['status' => 'confirmed']);

            return;
        }

        if (collect($statuses)->contains(fn (string $status): bool => $status !== 'pending')) {
            $this->update(['status' => 'processing']);

            return;
        }

        $this->update(['status' => 'pending']);
    }

    public function statusLabel(): string
    {
        if (app()->getLocale() === 'ar') {
            return match ($this->status) {
                'pending' => 'بانتظار التأكيد',
                'confirmed' => 'تم التأكيد',
                'processing' => 'قيد التجهيز والشحن',
                'completed' => 'مكتمل',
                'cancelled' => 'ملغي',
                default => $this->status,
            };
        }

        return match ($this->status) {
            'pending' => 'Pending Confirmation',
            'confirmed' => 'Confirmed',
            'processing' => 'Processing',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
            default => ucfirst($this->status),
        };
    }

    public function statusBadgeClasses(): string
    {
        return match ($this->status) {
            'completed' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20',
            'confirmed', 'processing' => 'bg-blue-500/10 text-blue-400 border-blue-500/20',
            'cancelled' => 'bg-rose-500/10 text-rose-400 border-rose-500/20',
            default => 'bg-amber-500/10 text-amber-400 border-amber-500/20',
        };
    }

    public function paymentMethodLabel(): string
    {
        $enum = PaymentMethod::tryFrom((string) $this->payment_method);

        if ($enum !== null) {
            return $enum->label();
        }

        return ucfirst(str_replace('_', ' ', (string) $this->payment_method));
    }
}
