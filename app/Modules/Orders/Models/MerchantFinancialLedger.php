<?php

namespace App\Modules\Orders\Models;

use App\Modules\Merchants\Models\Merchant;
use App\Modules\Orders\Enums\LedgerEntryType;
use App\Modules\Stores\Models\Store;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MerchantFinancialLedger extends Model
{
    use HasFactory;

    protected $fillable = [
        'public_id',
        'merchant_id',
        'store_id',
        'suborder_id',
        'settlement_id',
        'refund_request_id',
        'entry_type',
        'payment_method',
        'gross_amount',
        'commission_rate',
        'commission_amount',
        'net_merchant_amount',
        'running_balance_net',
        'running_balance_cod_debt',
        'description_ar',
        'description_en',
        'reference_id',
    ];

    protected $casts = [
        'entry_type' => LedgerEntryType::class,
        'gross_amount' => 'decimal:4',
        'commission_rate' => 'decimal:2',
        'commission_amount' => 'decimal:4',
        'net_merchant_amount' => 'decimal:4',
        'running_balance_net' => 'decimal:4',
        'running_balance_cod_debt' => 'decimal:4',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (MerchantFinancialLedger $ledger): void {
            if (empty($ledger->public_id)) {
                $ledger->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function suborder(): BelongsTo
    {
        return $this->belongsTo(Suborder::class);
    }

    public function settlement(): BelongsTo
    {
        return $this->belongsTo(Settlement::class);
    }

    public function refundRequest(): BelongsTo
    {
        return $this->belongsTo(RefundRequest::class);
    }

    public function getDescriptionAttribute(): string
    {
        return app()->getLocale() === 'ar'
            ? ($this->description_ar ?: ($this->description_en ?? $this->entry_type->labelAr()))
            : ($this->description_en ?: ($this->description_ar ?? $this->entry_type->labelEn()));
    }
}
