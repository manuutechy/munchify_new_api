<?php

namespace App\Modules\Vendors\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vendor extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'vendors';

    protected $fillable = [
        'user_id',
        'campus_id',
        'module_id',
        'name',
        'slug',
        'description',
        'logo_url',
        'cover_url',
        'phone',
        'address',
        'latitude',
        'longitude',
        'status',
        'commission_rate',
        'is_featured',
        'is_plus_partner',
        'plus_discount_pct',
        'rating',
        'total_reviews',
        'prep_time_minutes',
        'min_order_amount',
        'documents',
        'rejection_reason',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'commission_rate' => 'decimal:2',
        'is_featured' => 'boolean',
        'is_plus_partner' => 'boolean',
        'plus_discount_pct' => 'decimal:2',
        'rating' => 'decimal:2',
        'total_reviews' => 'integer',
        'prep_time_minutes' => 'integer',
        'min_order_amount' => 'decimal:2',
        'documents' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Users\Models\User::class, 'user_id');
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Catalogue\Models\Campus::class, 'campus_id');
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Modules\Models\Module::class, 'module_id');
    }

    public function hours(): HasMany
    {
        return $this->hasMany(VendorHour::class, 'vendor_id');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(\App\Modules\Catalogue\Models\Category::class, 'vendor_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(\App\Modules\Catalogue\Models\Product::class, 'vendor_id');
    }
}
