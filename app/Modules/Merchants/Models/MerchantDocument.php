<?php

namespace App\Modules\Merchants\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MerchantDocument extends Model
{
    protected $fillable = [
        'public_id',
        'merchant_id',
        'document_type',
        'private_object_key',
        'original_filename',
        'mime_type',
        'file_size_bytes',
        'status',
        'uploaded_by',
        'reviewed_by',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (MerchantDocument $doc): void {
            if (empty($doc->public_id)) {
                $doc->public_id = (string) Str::ulid();
            }
            if (empty($doc->status)) {
                $doc->status = 'pending';
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
