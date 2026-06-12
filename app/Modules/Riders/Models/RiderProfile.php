<?php

namespace App\Modules\Riders\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiderProfile extends Model
{
    use HasUuids;

    protected $table = 'rider_profiles';

    protected $fillable = [
        'user_id',
        'vehicle_type',
        'id_number',
        'documents',
        'zone_id',
        'is_online',
        'current_lat',
        'current_lng',
        'last_location_at',
        'rating',
        'total_deliveries',
        'acceptance_rate',
        'completion_rate',
        'on_time_rate',
        'earnings_today',
        'earnings_week',
        'earnings_total',
    ];

    protected $casts = [
        'documents' => 'array',
        'is_online' => 'boolean',
        'current_lat' => 'decimal:8',
        'current_lng' => 'decimal:8',
        'last_location_at' => 'datetime',
        'rating' => 'decimal:2',
        'total_deliveries' => 'integer',
        'acceptance_rate' => 'decimal:2',
        'completion_rate' => 'decimal:2',
        'on_time_rate' => 'decimal:2',
        'earnings_today' => 'decimal:2',
        'earnings_week' => 'decimal:2',
        'earnings_total' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Users\Models\User::class, 'user_id');
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Catalogue\Models\Zone::class, 'zone_id');
    }
}
