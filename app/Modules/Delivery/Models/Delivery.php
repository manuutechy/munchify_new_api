<?php

namespace App\Modules\Delivery\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Delivery extends Model
{
    use HasUuids;

    protected $table = 'deliveries';

    protected $fillable = [
        'order_id',
        'rider_id',
        'status',
        'pickup_lat',
        'pickup_lng',
        'dropoff_lat',
        'dropoff_lng',
        'distance_km',
        'estimated_minutes',
        'assigned_at',
        'picked_up_at',
        'delivered_at',
        'proof_photo_url',
        'rider_earnings',
    ];

    protected $casts = [
        'pickup_lat' => 'decimal:8',
        'pickup_lng' => 'decimal:8',
        'dropoff_lat' => 'decimal:8',
        'dropoff_lng' => 'decimal:8',
        'distance_km' => 'decimal:3',
        'estimated_minutes' => 'integer',
        'assigned_at' => 'datetime',
        'picked_up_at' => 'datetime',
        'delivered_at' => 'datetime',
        'rider_earnings' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Orders\Models\Order::class, 'order_id');
    }

    public function rider(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Users\Models\User::class, 'rider_id');
    }
}
