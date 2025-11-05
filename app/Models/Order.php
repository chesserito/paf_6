<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'publication_id',
        'paypal_order_id',
        'total_paid',
        'status',
        'code_coupon',
    ];

    // Relación con el usuario
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relación polimórfica con flipbooks
    public function flipbooks()
    {
        return $this->morphedByMany(
            Flipbook::class,
            'purchasable',
            'order_purchasable_item',
            'order_id',
            'purchasable_id'
        )
        ->withPivot('quantity')
        ->withTimestamps();
    }

    public function subscriptionPlans()
    {
        return $this->morphedByMany(
            SubscriptionPlan::class,
            'purchasable',
            'order_purchasable_item',
            'order_id',
            'purchasable_id'
        )
        ->withPivot('quantity')
        ->withTimestamps();
    }

    // Relación polimórfica con suscripciones
    public function subscriptions()
    {
        return $this->morphedByMany(Subscription::class, 'purchasable', 'order_purchasable_item', 'order_id', 'purchasable_id')
                    ->withPivot('quantity')
                    ->withTimestamps();
    }

    // Obtener flipbooks y suscripciones en general
    public function purchasableItems()
    {
        return $this->morphedByMany(
            Flipbook::class,
            'purchasable',
            'order_purchasable_item',
            'order_id',
            'purchasable_id'
        )->withPivot('quantity', 'purchasable_type')
        ->withTimestamps();
    }

    public function purchasableSubscriptionPlans()
    {
        return $this->morphedByMany(
            SubscriptionPlan::class,
            'purchasable',
            'order_purchasable_item',
            'order_id',
            'purchasable_id'
        )->withPivot('quantity', 'purchasable_type')
        ->withTimestamps();
    }


    public function publication()
    {
        return $this->belongsTo(Publication::class);
    }

    
    
}
