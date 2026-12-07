<?php

namespace App\Modules\Negotiations\Models;

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class NegotiationOffer extends Model
{
    protected $fillable = [
        'public_id',
        'negotiation_id',
        'sender_id',
        'sender_role',
        'listing_id',
        'offered_unit_price',
        'quantity',
        'status',
        'note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'offered_unit_price' => 'decimal:4',
            'quantity' => 'integer',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (NegotiationOffer $offer): void {
            if (empty($offer->public_id)) {
                $offer->public_id = (string) Str::ulid();
            }
        });
    }

    public function negotiation(): BelongsTo
    {
        return $this->belongsTo(Negotiation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }
}
