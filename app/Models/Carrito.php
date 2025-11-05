<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Carrito extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'purchasable_id',
        'purchasable_type',
        'quantity',
        'publication_id', // ← ✅ nuevo
    ];


    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relación polimórfica con ítems comprables
    public function purchasable()
    {
        return $this->morphTo();
    }
}