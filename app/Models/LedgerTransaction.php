<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use LogicException;

class LedgerTransaction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'public_id',
        'reference',
        'idempotency_key',
        'event_type',
        'source_type',
        'source_id',
        'reverses_transaction_id',
        'posted_by',
        'posted_at',
        'metadata_json',
    ];

    protected $casts = [
        'posted_at' => 'datetime',
        'metadata_json' => 'array',
        'created_at' => 'datetime',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (LedgerTransaction $tx): void {
            if (empty($tx->public_id)) {
                $tx->public_id = (string) Str::ulid();
            }
            if (empty($tx->reference)) {
                $tx->reference = 'LTX-'.strtoupper(Str::random(10));
            }
            if ($tx->posted_at === null) {
                $tx->posted_at = now();
            }
        });

        static::updating(function (): void {
            throw new LogicException('Posted ledger transactions are immutable. Post a reversing entry instead.');
        });

        static::deleting(function (): void {
            throw new LogicException('Posted ledger transactions cannot be deleted. Post a reversing entry instead.');
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function reverses(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_transaction_id');
    }
}
