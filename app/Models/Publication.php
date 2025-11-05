<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Publication extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'subdomain',
        'home_component',
        'logo_path',
        'active',
        'is_default',          // 🔹 ahora rellenable
    ];

    /**
     * Boot method: autogenera slug y mantiene único el is_default.
     */
    protected static function booted()
    {
        static::saving(function (Publication $pub) {
            // 1) Si no hay slug, lo generamos
            if (empty($pub->slug)) {
                $pub->slug = Str::slug($pub->name);
            }

            // 2) Si marcamos esta publicación como default, desmarcamos las demás
            if ($pub->is_default) {
                static::where('id', '<>', $pub->id)
                    ->update(['is_default' => false]);
            }
        });
    }

    /**
     * Scope para recuperar la publicación marcada como default.
     */
    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    /**
     * Relación con categorías.
     */
    public function categories()
    {
        return $this->hasMany(Category::class);
    }

    /**
     * Relación con flipbooks (opcional, para que puedas filtrar fácilmente).
     */
    public function flipbooks()
    {
        return $this->hasMany(Flipbook::class);
    }

    /**
     * Relación con planes de suscripción (opcional).
     */
    public function subscriptionPlans()
    {
        return $this->hasMany(SubscriptionPlan::class);
    }

    /**
     * Relación con cupones (opcional).
     */
    public function coupons()
    {
        return $this->hasMany(Coupon::class);
    }
}
