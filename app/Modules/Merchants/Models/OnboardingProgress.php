<?php

namespace App\Modules\Merchants\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnboardingProgress extends Model
{
    protected $table = 'onboarding_progress';

    protected $fillable = [
        'merchant_id',
        'business_created',
        'store_created',
        'first_listing_submitted',
        'first_listing_approved',
        'store_published',
        'verification_submitted',
        'verification_approved',
        'metadata',
    ];

    protected $casts = [
        'business_created' => 'boolean',
        'store_created' => 'boolean',
        'first_listing_submitted' => 'boolean',
        'first_listing_approved' => 'boolean',
        'store_published' => 'boolean',
        'verification_submitted' => 'boolean',
        'verification_approved' => 'boolean',
        'metadata' => 'array',
    ];

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }
}
