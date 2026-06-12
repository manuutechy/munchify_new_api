<?php

namespace App\Modules\Users\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasUuids, SoftDeletes;

    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'google_id',
        'avatar_url',
        'role',
        'is_active',
        'is_verified',
        'wallet_balance',
        'loyalty_points',
        'referral_code',
        'referred_by',
        'fcm_token',
        'last_seen_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
        'is_verified' => 'boolean',
        'wallet_balance' => 'decimal:2',
        'loyalty_points' => 'integer',
        'last_seen_at' => 'datetime',
    ];

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class, 'user_id');
    }

    public function riderProfile(): HasOne
    {
        return $this->hasOne(\App\Modules\Riders\Models\RiderProfile::class, 'user_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(\App\Modules\Orders\Models\Order::class, 'customer_id');
    }

    public function riderDeliveries(): HasMany
    {
        return $this->hasMany(\App\Modules\Orders\Models\Order::class, 'rider_id');
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(\App\Modules\Payments\Models\WalletTransaction::class, 'user_id');
    }

    public function mpesaTransactions(): HasMany
    {
        return $this->hasMany(\App\Modules\Payments\Models\MpesaTransaction::class, 'user_id');
    }

    public function splitPayments(): HasMany
    {
        return $this->hasMany(\App\Modules\Payments\Models\SplitPayment::class, 'user_id');
    }

    public function plusSubscriptions(): HasMany
    {
        return $this->hasMany(\App\Modules\Plus\Models\PlusSubscription::class, 'user_id');
    }

    public function listings(): HasMany
    {
        return $this->hasMany(\App\Modules\Marketplace\Models\Listing::class, 'seller_id');
    }

    public function listingOffers(): HasMany
    {
        return $this->hasMany(\App\Modules\Marketplace\Models\ListingOffer::class, 'buyer_id');
    }

    public function loyaltyTransactions(): HasMany
    {
        return $this->hasMany(LoyaltyTransaction::class, 'user_id');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class, 'referrer_id');
    }
}
