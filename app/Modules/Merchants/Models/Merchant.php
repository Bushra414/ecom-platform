<?php

namespace App\Modules\Merchants\Models;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Merchants\Enums\BusinessType;
use App\Modules\Merchants\Enums\MerchantStatus;
use App\Modules\Merchants\Enums\VerificationStatus;
use App\Modules\Orders\Models\MerchantFinancialLedger;
use App\Modules\Stores\Models\Store;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Merchant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'public_id',
        'display_name',
        'legal_name',
        'business_type',
        'description',
        'logo_key',
        'verification_status',
        'status',
        'preferred_payout_method',
        'payout_instapay_encrypted',
        'payout_bank_name',
        'payout_bank_account_holder',
        'payout_bank_account_encrypted',
        'onboarding_progress',
    ];

    protected $hidden = [
        'payout_instapay_encrypted',
        'payout_bank_account_encrypted',
    ];

    protected $casts = [
        'business_type' => BusinessType::class,
        'verification_status' => VerificationStatus::class,
        'status' => MerchantStatus::class,
        'payout_instapay_encrypted' => 'encrypted',
        'payout_bank_account_encrypted' => 'encrypted',
        'onboarding_progress' => 'array',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Merchant $merchant): void {
            if (empty($merchant->public_id)) {
                $merchant->public_id = (string) Str::ulid();
            }
            if (empty($merchant->verification_status)) {
                $merchant->verification_status = VerificationStatus::NotSubmitted;
            }
            if (empty($merchant->status)) {
                $merchant->status = MerchantStatus::Active;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function members(): HasMany
    {
        return $this->hasMany(MerchantMember::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'merchant_members')
            ->withPivot(['role', 'status', 'joined_at'])
            ->withTimestamps();
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'merchant_categories')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function stores(): HasMany
    {
        return $this->hasMany(Store::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(MerchantDocument::class);
    }

    public function verificationReviews(): HasMany
    {
        return $this->hasMany(MerchantVerificationReview::class);
    }

    public function onboarding(): HasOne
    {
        return $this->hasOne(OnboardingProgress::class);
    }

    public function financialLedgers(): HasMany
    {
        return $this->hasMany(MerchantFinancialLedger::class);
    }

    public function maskedPayoutDestination(): ?string
    {
        $method = $this->preferred_payout_method ?: 'cash';

        if ($method === 'cash') {
            return 'Cash pickup / handoff';
        }

        if ($method === 'instapay') {
            $raw = $this->payout_instapay_encrypted;
            if (empty($raw)) {
                return null;
            }
            $at = strpos($raw, '@');
            if ($at !== false) {
                $prefix = substr($raw, 0, min(2, $at));

                return $prefix.'***'.substr($raw, $at);
            }

            return str_repeat('*', max(0, strlen($raw) - 4)).substr($raw, -4);
        }

        if ($method === 'bank_transfer') {
            $raw = $this->payout_bank_account_encrypted;
            if (empty($raw)) {
                return $this->payout_bank_name;
            }
            $last4 = substr($raw, -4);

            return trim(($this->payout_bank_name ? $this->payout_bank_name.' ' : '').'****'.$last4);
        }

        return null;
    }

    public function initialStore(): ?Store
    {
        return $this->stores()->oldest('id')->first();
    }

    public function canCreateAdditionalStore(): bool
    {
        $initial = $this->initialStore();
        if (! $initial) {
            return false;
        }

        return $initial->isVerified() || $this->verification_status?->isApproved();
    }

    public function hasOwner(User $user): bool
    {
        return $this->members()
            ->where('user_id', $user->id)
            ->where('role', 'owner')
            ->where('status', 'active')
            ->exists();
    }

    public function hasMember(User $user): bool
    {
        return $this->members()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();
    }
}
