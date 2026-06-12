<?php

namespace App\Modules\Catalogue\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Zone extends Model
{
    use HasUuids;

    protected $table = 'zones';

    protected $fillable = [
        'campus_id',
        'name',
        'polygon',
        'is_active',
    ];

    protected $casts = [
        'polygon' => 'array',
        'is_active' => 'boolean',
    ];

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class, 'campus_id');
    }
}
