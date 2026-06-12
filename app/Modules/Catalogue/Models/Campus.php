<?php

namespace App\Modules\Catalogue\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campus extends Model
{
    use HasUuids;

    protected $table = 'campuses';

    protected $fillable = [
        'name',
        'slug',
        'city',
        'latitude',
        'longitude',
        'radius_km',
        'is_active',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'radius_km' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function zones(): HasMany
    {
        return $this->hasMany(Zone::class, 'campus_id');
    }

    public function vendors(): HasMany
    {
        return $this->hasMany(\App\Modules\Vendors\Models\Vendor::class, 'campus_id');
    }
}
