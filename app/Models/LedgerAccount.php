<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LedgerAccount extends Model
{
    protected $fillable = [
        'code',
        'name_en',
        'name_ar',
        'category',
        'owner_type',
        'owner_id',
        'currency',
    ];

    public function entries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }
}
