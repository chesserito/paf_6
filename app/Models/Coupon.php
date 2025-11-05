<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use App\Models\Publication; // 🔹 importa el modelo

class Coupon extends Model
{
    protected $fillable = [
        'publication_id',  
        'code',
        'discount_type',
        'discount_amount',
        'expires_at',
        'usage_limit',
        'used_times',
        'active',
        'salesman',
        'featured',       
        'show_globally',  
        'banner_title', 
        'banner_message',
    ];

    // 🔹 define la relación
    public function publication()
    {
        return $this->belongsTo(Publication::class);
    }

    public function isValid()
    {
        if (!$this->active) {
            return false;
        }

        if ($this->expires_at && Carbon::now()->gt(Carbon::parse($this->expires_at))) {
            return false;
        }

        if ($this->usage_limit && $this->used_times >= $this->usage_limit) {
            return false;
        }

        return true;
    }

    public function incrementUsage()
    {
        $this->increment('used_times');
    }

    public function purchasables()
    {
        return $this->morphedByMany(
            Flipbook::class,
            'purchasable',
            'coupon_purchasable',
            'coupon_id',
            'purchasable_id'
        )->union(
            $this->morphedByMany(
                SubscriptionPlan::class,
                'purchasable',
                'coupon_purchasable',
                'coupon_id',
                'purchasable_id'
            )
        );
    }

    public function flipbooks()
    {
        return $this->morphedByMany(Flipbook::class, 'purchasable', 'coupon_purchasable');
    }
    
    public function subscriptionPlans()
    {
        return $this->morphedByMany(SubscriptionPlan::class, 'purchasable', 'coupon_purchasable');
    }
}
