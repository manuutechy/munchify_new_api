<?php

namespace App\Modules\Plus\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlusPlan extends Model
{
    use HasUuids;

    protected $table = 'plus_plans';

    protected $fillable = [
        'name',
        'slug',
        'price',
        'billing_days',
        'trial_days',
        'is_active',
        'features',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'billing_days' => 'integer',
        'trial_days' => 'integer',
        'is_active' => 'boolean',
        'features' => 'array',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(PlusSubscription::class, 'plan_id');
    }
}
