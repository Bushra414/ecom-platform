<?php

namespace App\Modules\Delivery\Models;

use App\Models\User;
use App\Modules\Orders\Models\Order;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DeliverySubsidyRule extends Model
{
    protected $fillable = [
        'public_id',
        'name_en',
        'name_ar',
        'min_order_value',
        'max_order_value',
        'subsidy_type',
        'subsidy_value',
        'subsidy_percentage',
        'max_platform_subsidy',
        'is_legacy_fixed',
        'priority',
        'effective_from',
        'effective_to',
        'is_active',
        'archived_at',
        'created_by',
    ];

    protected $casts = [
        'min_order_value' => 'decimal:4',
        'max_order_value' => 'decimal:4',
        'subsidy_value' => 'decimal:4',
        'subsidy_percentage' => 'decimal:2',
        'max_platform_subsidy' => 'decimal:4',
        'is_legacy_fixed' => 'boolean',
        'priority' => 'integer',
        'effective_from' => 'datetime',
        'effective_to' => 'datetime',
        'is_active' => 'boolean',
        'archived_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (DeliverySubsidyRule $rule): void {
            if (empty($rule->public_id)) {
                $rule->public_id = (string) Str::ulid();
            }
            if (empty($rule->subsidy_type) && ! $rule->is_legacy_fixed) {
                $rule->subsidy_type = 'percentage';
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeEligiblePercentageTiers(Builder $query): Builder
    {
        return $query
            ->where('is_legacy_fixed', false)
            ->whereNull('archived_at');
    }

    /**
     * Determine whether this tier applies to the given merchandise subtotal using half-open ranges:
     * min_order_value <= V < max_order_value (or V >= min_order_value when max_order_value is null).
     */
    public function appliesTo(float $merchandiseSubtotal, ?CarbonInterface $at = null): bool
    {
        if ($this->is_legacy_fixed || $this->archived_at !== null || ! $this->is_active) {
            return false;
        }

        if ($merchandiseSubtotal < 0) {
            return false;
        }

        $now = $at ?? now();

        if ($this->effective_from !== null && $now->lt($this->effective_from)) {
            return false;
        }

        if ($this->effective_to !== null && $now->gt($this->effective_to)) {
            return false;
        }

        $min = (float) $this->min_order_value;
        if ($merchandiseSubtotal < $min) {
            return false;
        }

        if ($this->max_order_value !== null && $merchandiseSubtotal >= (float) $this->max_order_value) {
            return false;
        }

        return true;
    }

    public function effectivePercentage(): float
    {
        if ($this->is_legacy_fixed) {
            return 0.0;
        }

        $pct = (float) $this->subsidy_percentage;

        return round(max(0.0, min(100.0, $pct)), 2);
    }

    public function computePercentageSubsidy(float $grossDeliveryCost): float
    {
        $gross = round(max(0.0, $grossDeliveryCost), 2);
        $pct = $this->effectivePercentage();

        return round($gross * ($pct / 100.0), 2);
    }

    public function computeSubsidy(float $grossDeliveryCost): float
    {
        if ($this->is_legacy_fixed) {
            return 0.0;
        }

        $gross = round(max(0.0, $grossDeliveryCost), 2);
        $raw = $this->computePercentageSubsidy($gross);

        if ($this->max_platform_subsidy !== null) {
            $cap = round(max(0.0, (float) $this->max_platform_subsidy), 2);
            $raw = min($raw, $cap);
        }

        return round(max(0.0, min($raw, $gross)), 2);
    }

    public function isReferencedByOrders(): bool
    {
        return Order::query()->where('applied_subsidy_rule_id', $this->id)->exists();
    }
}
