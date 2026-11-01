<?php

namespace App\Modules\Stores\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Market extends Model
{
    use HasFactory;

    protected $fillable = [
        'public_id',
        'city_id',
        'name_ar',
        'name_en',
        'slug',
        'description_ar',
        'description_en',
        'status',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Market $market): void {
            if (empty($market->public_id)) {
                $market->public_id = (string) Str::ulid();
            }
            if (empty($market->slug)) {
                $market->slug = Str::slug($market->name_en ?? $market->name_ar);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function stores(): HasMany
    {
        return $this->hasMany(Store::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
