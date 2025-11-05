<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrintPermission extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'flipbook_id',
        'prints_allowed',
        'prints_used',
    ];

    // Relación con el usuario
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relación con el flipbook
    public function flipbook()
    {
        return $this->belongsTo(Flipbook::class);
    }
}
