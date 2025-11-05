<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    use HasFactory;

    /**
     * Los atributos que se pueden asignar en masa.
     */
    protected $fillable = [
        'name',
        'duration',
        'price',
        'description',
        'publication_id',           // 🔹 ya existía
        'tier',                     // 🔹 'basic' o 'plus'
        'includes_print',           // 🔹 permite impresión
        'includes_activation_keys', // 🔹 permite generación de claves
    ];

    /**
     * Valores por defecto para los nuevos registros.
     */
    protected $attributes = [
        'tier'                     => 'basic',
        'includes_print'           => false,
        'includes_activation_keys' => false,
    ];

    /**
     * Casts para atributos especiales.
     */
    protected $casts = [
        'includes_print'           => 'boolean',
        'includes_activation_keys' => 'boolean',
    ];

    /**
     * Relación con Publicación.
     */
    public function publication()
    {
        return $this->belongsTo(Publication::class);
    }

    /**
     * Scope para filtrar por la publicación activa.
     */
    public function scopeForCurrentPublication($query)
    {
        if ($id = publication()?->id) {
            $query->where('publication_id', $id);
        }
    }

    /**
     * Relación con descuentos de suscripción.
     */
    public function discounts()
    {
        return $this->hasMany(SubscriptionDiscount::class);
    }

    /**
     * Relación polimórfica con Carrito.
     */
    public function carrito()
    {
        return $this->morphMany(Carrito::class, 'purchasable');
    }

    /**
     * Relación polimórfica como purchasable.
     */
    public function purchasable()
    {
        return $this->morphOne(Purchasable::class, 'purchasable');
    }

    /**
     * Devuelve true si es plan Plus.
     */
    public function isPlus(): bool
    {
        return $this->tier === 'plus';
    }

    /**
     * Devuelve true si el plan incluye impresión.
     */
    public function allowsPrint(): bool
    {
        return $this->includes_print;
    }

    /**
     * Devuelve true si el plan incluye generación de claves de activación.
     */
    public function allowsActivationKeys(): bool
    {
        return $this->includes_activation_keys;
    }
}
