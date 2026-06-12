<?php

namespace App\Modules\Orders\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'orders';

    protected $fillable = [
        'order_number',
        'customer_id',
        'vendor_id',
        'rider_id',
        'address_id',
        'group_order_id',
        'status',
        'type',
        'scheduled_at',
        'subtotal',
        'delivery_fee',
        'discount_amount',
        'total_amount',
        'promo_code',
        'is_plus_order',
        'payment_method',
        'payment_status',
        'special_instructions',
        'estimated_delivery',
        'delivered_at',
        'cancelled_at',
        'cancel_reason',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'is_plus_order' => 'boolean',
        'estimated_delivery' => 'datetime',
        'delivered_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Users\Models\User::class, 'customer_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Vendors\Models\Vendor::class, 'vendor_id');
    }

    public function rider(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Users\Models\User::class, 'rider_id');
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Users\Models\Address::class, 'address_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id');
    }

    public function groupOrder(): BelongsTo
    {
        return $this->belongsTo(GroupOrder::class, 'group_order_id');
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(\App\Modules\Delivery\Models\Delivery::class, 'order_id');
    }
}
