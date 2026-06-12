<?php

namespace App\Modules\Orders\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GroupOrder extends Model
{
    use HasUuids;

    protected $table = 'group_orders';

    protected $fillable = [
        'initiated_by',
        'vendor_id',
        'status',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function initiator(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Users\Models\User::class, 'initiated_by');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Vendors\Models\Vendor::class, 'vendor_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(GroupOrderParticipant::class, 'group_order_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'group_order_id');
    }
}
