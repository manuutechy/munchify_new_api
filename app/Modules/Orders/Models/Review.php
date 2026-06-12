<?php

namespace App\Modules\Orders\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use HasUuids;

    protected $table = 'reviews';

    protected $fillable = [
        'order_id',
        'reviewer_id',
        'vendor_id',
        'rider_id',
        'vendor_rating',
        'rider_rating',
        'comment',
    ];

    protected $casts = [
        'vendor_rating' => 'integer',
        'rider_rating' => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Users\Models\User::class, 'reviewer_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Vendors\Models\Vendor::class, 'vendor_id');
    }

    public function rider(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Users\Models\User::class, 'rider_id');
    }
}
