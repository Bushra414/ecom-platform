<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformSettingHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'platform_setting_id',
        'key',
        'old_value',
        'new_value',
        'reason',
        'changed_by',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function setting(): BelongsTo
    {
        return $this->belongsTo(PlatformSetting::class, 'platform_setting_id');
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
