<?php

namespace App\Modules\Orders\Models;

use App\Models\User;
use App\Modules\Merchants\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class RefundRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'public_id',
        'order_id',
        'suborder_id',
        'customer_id',
        'merchant_id',
        'reason',
        'description',
        'amount',
        'status',
        'merchant_response',
        'merchant_notes',
        'merchant_evidence_media',
        'contested_at',
        'evidence_media',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:4',
        'evidence_media' => 'array',
        'merchant_evidence_media' => 'array',
        'contested_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (RefundRequest $refund): void {
            if (empty($refund->public_id)) {
                $refund->public_id = (string) Str::ulid();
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

    public function suborder(): BelongsTo
    {
        return $this->belongsTo(Suborder::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Get the localized label for the refund request status.
     */
    public function statusLabel(?string $locale = null): string
    {
        $isAr = ($locale ?? app()->getLocale()) === 'ar';

        return match ($this->status) {
            'pending' => $isAr ? 'بانتظار مراجعة المتجر' : 'Pending Merchant Review',
            'under_review' => $isAr ? 'قيد مراجعة الإدارة' : 'Under Admin Review',
            'approved' => $isAr ? 'تمت الموافقة على الاسترجاع' : 'Refund Approved',
            'rejected' => $isAr ? 'تم رفض الاسترجاع' : 'Return Rejected',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }

    /**
     * Get the Tailwind badge classes for the refund request status.
     */
    public function statusBadgeClasses(): string
    {
        return match ($this->status) {
            'approved' => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/40',
            'under_review' => 'bg-sky-500/15 text-sky-300 border-sky-500/40',
            'rejected' => 'bg-rose-500/15 text-rose-300 border-rose-500/40',
            default => 'bg-amber-500/15 text-amber-300 border-amber-500/40',
        };
    }

    /**
     * Get the Material Symbols icon name for the refund request status.
     */
    public function statusIcon(): string
    {
        return match ($this->status) {
            'approved' => 'assignment_turned_in',
            'under_review' => 'gavel',
            'rejected' => 'highlight_off',
            default => 'assignment_return',
        };
    }

    /**
     * Get the localized label for the return/refund reason.
     */
    public function reasonLabel(?string $locale = null): string
    {
        $isAr = ($locale ?? app()->getLocale()) === 'ar';

        return match ($this->reason) {
            'defective' => $isAr ? 'عيب صناعة / المنتج لا يعمل' : 'Defective product',
            'wrong_item' => $isAr ? 'وصل منتج مختلف' : 'Wrong item received',
            'not_as_described' => $isAr ? 'غير مطابق للمواصفات' : 'Not as described',
            'damaged_in_transit' => $isAr ? 'تلف أثناء الشحن' : 'Damaged in transit',
            'missing_parts' => $isAr ? 'نقص في الملحقات' : 'Missing parts',
            'other' => $isAr ? 'أخرى' : 'Other',
            default => ucfirst(str_replace('_', ' ', (string) $this->reason)),
        };
    }
}
