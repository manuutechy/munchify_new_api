<?php

namespace App\Modules\Payments\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payout extends Model
{
    use HasUuids;

    protected $table = 'payouts';

    protected $fillable = [
        'user_id',
        'amount',
        'type',
        'status',
        'mpesa_receipt',
        'processed_by',
        'processed_at',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'processed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Users\Models\User::class, 'user_id');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Users\Models\User::class, 'processed_by');
    }
}
