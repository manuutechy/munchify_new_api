<?php

namespace App\Modules\Auth\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeatureFlag extends Model
{
    use HasUuids;

    protected $table = 'feature_flags';

    protected $fillable = [
        'key',
        'is_enabled',
        'campus_id',
        'config',
        'updated_by',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'config' => 'array',
    ];

    public function campus(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Catalogue\Models\Campus::class, 'campus_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Users\Models\User::class, 'updated_by');
    }
}
