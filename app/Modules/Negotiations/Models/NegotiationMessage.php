<?php

namespace App\Modules\Negotiations\Models;

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\Suborder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class NegotiationMessage extends Model
{
    protected $fillable = [
        'public_id',
        'negotiation_id',
        'sender_id',
        'sender_role',
        'body',
        'attached_order_id',
        'attached_suborder_id',
        'attached_listing_id',
        'read_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (NegotiationMessage $message): void {
            if (empty($message->public_id)) {
                $message->public_id = (string) Str::ulid();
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

    public function attachedOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'attached_order_id');
    }

    public function attachedSuborder(): BelongsTo
    {
        return $this->belongsTo(Suborder::class, 'attached_suborder_id');
    }

    public function attachedListing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'attached_listing_id');
    }
}
