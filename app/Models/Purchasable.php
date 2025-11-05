<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Purchasable extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchasable_id',
        'purchasable_type',
        'price',
    ];

    // Relación inversa con Carrito
    public function carrito()
    {
        return $this->hasMany(Carrito::class, 'purchasable_id');
    }

    // Relación polimórfica
    public function purchasable()
    {
        //Log::info('Recuperando el modelo real de Purchasable:', ['purchasable_id' => $this->purchasable_id, 'purchasable_type' => $this->purchasable_type]);
        return $this->morphTo();
    }
    

// Método para obtener el título o nombre del producto
public function getProductNameAttribute()
{
    //Log::info('Obteniendo el nombre del producto para Purchasable ID:', ['purchasable_id' => $this->purchasable_id]);

    if ($this->purchasable instanceof Flipbook) {
        //Log::info('Es un Flipbook:', ['title' => $this->purchasable->title]);
        return $this->purchasable->title;
    } elseif ($this->purchasable instanceof SubscriptionPlan) {
        //Log::info('Es un SubscriptionPlan:', ['name' => $this->purchasable->name]);
        return $this->purchasable->name;
    } else {
        //Log::warning('Tipo de producto desconocido para Purchasable ID:', ['purchasable_id' => $this->purchasable_id]);
        return 'Producto no disponible';
    }
}

    
}
