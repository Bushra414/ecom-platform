<?php

namespace App\Modules\Identity\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class UserDevice extends Model
{
    protected $fillable = [
        'user_id',
        'token',
        'platform',
        'device_name',
        'locale',
        'last_seen_at',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (UserDevice $device): void {
            if (empty($device->public_id)) {
                $device->public_id = (string) Str::ulid();
            }
        });
    }

    /**
     * Get the user that owns the device.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
        ];
    }
}
