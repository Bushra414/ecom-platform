<?php

namespace App\Modules\Orders\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayoutHoliday extends Model
{
    protected $fillable = [
        'date',
        'name_en',
        'name_ar',
        'is_recurring_annual',
        'created_by',
    ];

    protected $casts = [
        'date' => 'date',
        'is_recurring_annual' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
