<?php

namespace App\Modules\Payments\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MpesaTransaction extends Model
{
    use HasUuids;

    protected $table = 'mpesa_transactions';

    protected $fillable = [
        'user_id',
        'reference_id',
        'type',
        'merchant_request_id',
        'checkout_request_id',
        'mpesa_receipt',
        'phone',
        'amount',
        'status',
        'result_code',
        'result_description',
        'raw_callback',
        'idempotency_key',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'raw_callback' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Users\Models\User::class, 'user_id');
    }
}
