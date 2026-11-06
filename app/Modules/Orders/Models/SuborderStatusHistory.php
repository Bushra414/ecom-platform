<?php

namespace App\Modules\Orders\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuborderStatusHistory extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'suborder_status_history';

    protected $fillable = [
        'suborder_id',
        'from_status',
        'to_status',
        'actor_id',
        'actor_type',
        'notes',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function suborder(): BelongsTo
    {
        return $this->belongsTo(Suborder::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
