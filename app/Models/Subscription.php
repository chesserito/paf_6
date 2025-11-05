<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'subscription_plan_id',
        'start_date',
        'end_date',
        'status',
        'total_cost',
    ];

    protected $dates = [
        'start_date',
        'end_date',
    ];

    /**
     * Obtiene el plan de suscripción asociado.
     */


    public function subscriptionPlan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }
    /**
     * Verifica si la suscripción está activa.
     */
    public function isActive()
    {
        return $this->status === 'active' && $this->end_date->isFuture();
    }

    /**
     * Relación con el usuario.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relación con las órdenes.
     */
    public function orders()
    {
        return $this->belongsToMany(Order::class, 'order_purchasable_item', 'purchasable_id', 'order_id')
                    ->withPivot('quantity')
                    ->withTimestamps();
    }

}
