<?php

namespace App\Modules\Orders\Models;

use App\Models\User;
use App\Modules\Delivery\Models\DeliveryAssignment;
use App\Modules\Delivery\Models\DeliveryPriceEstimate;
use App\Modules\Delivery\Models\Driver;
use App\Modules\Merchants\Models\Merchant;
use App\Modules\Negotiations\Models\Negotiation;
use App\Modules\Stores\Models\Store;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

class Suborder extends Model
{
    use HasFactory;

    protected $fillable = [
        'public_id',
        'order_id',
        'merchant_id',
        'store_id',
        'driver_id',
        'suborder_number',
        'status',
        'fulfillment_type',
        'pickup_code',
        'delivery_otp',
        'delivery_otp_hash',
        'delivery_otp_encrypted',
        'delivery_otp_verified_at',
        'delivery_proof_media',
        'subtotal',
        'shipping_fee',
        'delivery_price_estimate_id',
        'total_amount',
        'estimated_weight_kg',
        'weight_range',
        'tracking_number',
        'notes',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
    ];

    protected $hidden = [
        'delivery_otp',
        'delivery_otp_hash',
        'delivery_otp_encrypted',
    ];

    protected $casts = [
        'subtotal' => 'decimal:4',
        'shipping_fee' => 'decimal:4',
        'total_amount' => 'decimal:4',
        'delivery_otp_verified_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'delivery_proof_media' => 'array',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Suborder $suborder): void {
            if (empty($suborder->public_id)) {
                $suborder->public_id = (string) Str::ulid();
            }
            if (empty($suborder->suborder_number)) {
                $suborder->suborder_number = 'SUB-'.strtoupper(Str::random(8));
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function deliveryAssignments(): HasMany
    {
        return $this->hasMany(DeliveryAssignment::class)->latest('id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(SuborderStatusHistory::class)->orderBy('created_at', 'desc');
    }

    public function financialLedgers(): HasMany
    {
        return $this->hasMany(MerchantFinancialLedger::class);
    }

    public function refundRequests(): HasMany
    {
        return $this->hasMany(RefundRequest::class);
    }

    public function negotiations(): HasMany
    {
        return $this->hasMany(Negotiation::class)->latest('id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function deliveryPriceEstimate(): BelongsTo
    {
        return $this->belongsTo(DeliveryPriceEstimate::class, 'delivery_price_estimate_id');
    }

    public function canBeCancelledByCustomer(): bool
    {
        return $this->status === 'pending';
    }

    public function canRequestReturn(): bool
    {
        if (! $this->isDelivered()) {
            return false;
        }

        if ($this->remainingRefundableAmount() <= 0.0) {
            return false;
        }

        $windowDays = (int) config('storefront.return_window_days', 14);
        $referenceDate = $this->delivery_otp_verified_at;

        if ($referenceDate === null) {
            $deliveredEvent = $this->relationLoaded('statusHistory')
                ? $this->statusHistory->first(fn ($h) => in_array($h->to_status, ['delivered', 'completed'], true))
                : $this->statusHistory()->whereIn('to_status', ['delivered', 'completed'])->first();

            $referenceDate = $deliveredEvent?->created_at ?? $this->created_at;
        }

        return $referenceDate !== null && $referenceDate->copy()->addDays($windowDays)->isFuture();
    }

    public function remainingRefundableAmount(): float
    {
        $approvedTotal = $this->relationLoaded('refundRequests')
            ? (float) $this->refundRequests->where('status', 'approved')->sum('amount')
            : (float) $this->refundRequests()->where('status', 'approved')->sum('amount');

        return max(0.0, round((float) $this->total_amount - $approvedTotal, 4));
    }

    public function hasOpenRefundClaim(): bool
    {
        if ($this->relationLoaded('refundRequests')) {
            return $this->refundRequests->whereIn('status', ['pending', 'under_review'])->isNotEmpty();
        }

        return $this->refundRequests()->whereIn('status', ['pending', 'under_review'])->exists();
    }

    public function hasDeliveryOtp(): bool
    {
        return ! empty($this->delivery_otp_hash)
            || ! empty($this->delivery_otp_encrypted)
            || ! empty($this->attributes['delivery_otp'] ?? null);
    }

    public function getDeliveryOtpAttribute(?string $value): ?string
    {
        if (! empty($value)) {
            return $value;
        }

        if (! empty($this->delivery_otp_encrypted)) {
            try {
                return Crypt::decryptString($this->delivery_otp_encrypted);
            } catch (Throwable) {
                return null;
            }
        }

        return null;
    }

    public function isHandoverOtpWindowActive(): bool
    {
        if ($this->fulfillment_type !== 'store_pickup') {
            return false;
        }

        return $this->status === 'ready_for_pickup'
            && $this->delivery_otp_verified_at === null
            && $this->hasDeliveryOtp();
    }

    public function revealCustomerHandoverOtp(): ?string
    {
        if (! $this->isHandoverOtpWindowActive()) {
            return null;
        }

        return $this->delivery_otp;
    }

    public function generateDeliveryOtp(): string
    {
        $otp = (string) random_int(100000, 999999);
        $this->update([
            'delivery_otp' => null,
            'delivery_otp_hash' => Hash::make($otp),
            'delivery_otp_encrypted' => Crypt::encryptString($otp),
        ]);

        return $otp;
    }

    public function verifyDeliveryOtp(string $otp): bool
    {
        $trimmed = trim($otp);
        if ($trimmed === '') {
            return false;
        }

        $matched = false;
        if (! empty($this->delivery_otp_hash)) {
            $matched = Hash::check($trimmed, $this->delivery_otp_hash);
        } elseif (! empty($this->delivery_otp)) {
            $matched = hash_equals(trim((string) $this->delivery_otp), $trimmed);
        }

        if ($matched) {
            $this->update([
                'delivery_otp_verified_at' => now(),
            ]);

            return true;
        }

        return false;
    }

    public function isDelivered(): bool
    {
        return in_array($this->status, ['delivered', 'completed'], true);
    }

    public function statusLabelAr(): string
    {
        return self::labelForStatus($this->status, 'ar');
    }

    public function statusLabelEn(): string
    {
        return self::labelForStatus($this->status, 'en');
    }

    /**
     * Resolve a human-readable label for any suborder status code.
     */
    public static function labelForStatus(string $status, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        if ($locale === 'ar') {
            return match ($status) {
                'pending' => 'في انتظار التأكيد',
                'confirmed' => 'مؤكد',
                'in_preparation', 'preparing' => 'جاري التجهيز',
                'ready_for_pickup' => 'جاهز للاستلام من الفرع',
                'handed_to_courier', 'out_for_delivery' => 'خرج للتوصيل',
                'delivered' => 'تم التوصيل',
                'completed' => 'مكتمل بنجاح',
                'cancelled' => 'ملغي',
                'rejected' => 'مرفوض',
                'delivery_failed' => 'تعذر التوصيل',
                'disputed' => 'قيد النزاع',
                'refunded' => 'مسترد',
                default => $status,
            };
        }

        return match ($status) {
            'pending' => 'Pending Confirmation',
            'confirmed' => 'Confirmed',
            'in_preparation', 'preparing' => 'Preparing',
            'ready_for_pickup' => 'Ready for Pickup',
            'handed_to_courier', 'out_for_delivery' => 'Out for Delivery',
            'delivered' => 'Delivered',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
            'rejected' => 'Rejected',
            'delivery_failed' => 'Delivery Failed',
            'disputed' => 'Disputed',
            'refunded' => 'Refunded',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    public function statusBadgeClasses(): string
    {
        return match ($this->status) {
            'delivered', 'completed' => 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20',
            'confirmed', 'in_preparation', 'preparing' => 'bg-blue-500/10 text-blue-400 border-blue-500/20',
            'ready_for_pickup', 'handed_to_courier', 'out_for_delivery' => 'bg-amber-500/10 text-amber-400 border-amber-500/20',
            'cancelled', 'rejected', 'delivery_failed' => 'bg-rose-500/10 text-rose-400 border-rose-500/20',
            'disputed', 'refunded' => 'bg-purple-500/10 text-purple-400 border-purple-500/20',
            default => 'bg-slate-500/10 text-slate-400 border-slate-500/20',
        };
    }
}
