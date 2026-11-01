<?php

namespace App\Modules\Stores\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MarketAdditionRequest extends Model
{
    protected $fillable = [
        'public_id',
        'user_id',
        'requested_market_name',
        'city_name',
        'notes',
        'status',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (MarketAdditionRequest $req): void {
            if (empty($req->public_id)) {
                $req->public_id = (string) Str::ulid();
            }
            if (empty($req->status)) {
                $req->status = 'pending';
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
