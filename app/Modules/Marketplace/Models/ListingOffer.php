<?php

namespace App\Modules\Marketplace\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingOffer extends Model
{
    use HasUuids;

    protected $table = 'listing_offers';

    protected $fillable = [
        'listing_id',
        'buyer_id',
        'amount',
        'message',
        'status',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'listing_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Users\Models\User::class, 'buyer_id');
    }
}
