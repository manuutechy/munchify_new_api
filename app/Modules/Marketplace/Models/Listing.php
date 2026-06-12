<?php

namespace App\Modules\Marketplace\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Listing extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'listings';

    protected $fillable = [
        'seller_id',
        'module_id',
        'campus_id',
        'title',
        'description',
        'price',
        'is_negotiable',
        'condition',
        'images',
        'status',
        'contact_whatsapp',
        'views_count',
        'expires_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_negotiable' => 'boolean',
        'images' => 'array',
        'contact_whatsapp' => 'boolean',
        'views_count' => 'integer',
        'expires_at' => 'datetime',
    ];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Users\Models\User::class, 'seller_id');
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Modules\Models\Module::class, 'module_id');
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Catalogue\Models\Campus::class, 'campus_id');
    }

    public function offers(): HasMany
    {
        return $this->hasMany(ListingOffer::class, 'listing_id');
    }
}
