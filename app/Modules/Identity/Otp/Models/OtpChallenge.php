<?php

namespace App\Modules\Identity\Otp\Models;

use App\Modules\Identity\Otp\Enums\OtpStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class OtpChallenge extends Model
{
    protected $fillable = [
        'public_id',
        'phone',
        'code_hash',
        'purpose',
        'attempts',
        'max_attempts',
        'status',
        'expires_at',
        'verified_at',
        'ip_address',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'verified_at' => 'datetime',
        'attempts' => 'integer',
        'max_attempts' => 'integer',
        'status' => OtpStatus::class,
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (OtpChallenge $challenge): void {
            if (empty($challenge->public_id)) {
                $challenge->public_id = (string) Str::ulid();
            }
            if (empty($challenge->status)) {
                $challenge->status = OtpStatus::Pending;
            }
        });
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isExhausted(): bool
    {
        return $this->attempts >= $this->max_attempts;
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}
