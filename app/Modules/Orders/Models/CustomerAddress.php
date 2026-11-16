<?php

namespace App\Modules\Orders\Models;

use App\Models\User;
use App\Modules\Stores\Models\City;
use App\Modules\Stores\Models\Governorate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerAddress extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'recipient_name',
        'phone',
        'governorate_id',
        'city_id',
        'street_address',
        'building_no',
        'floor_no',
        'apartment_no',
        'landmark',
        'plus_code',
        'latitude',
        'longitude',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }

    public function formattedLocation(): string
    {
        $parts = array_filter([
            $this->city?->name,
            $this->governorate?->name,
        ]);

        return ! empty($parts) ? implode(', ', $parts) : (app()->getLocale() === 'ar' ? 'مصر' : 'Egypt');
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }
}
