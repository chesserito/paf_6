<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivationKey extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'flipbook_id',
        'user_id',
        'source', 
        'numact',
        'blocked',
        'lastsystemid',
        'lastip',
        'lastverif',
    ];

    /**
     * Relación con Flipbook
     */
    public function flipbook()
    {
        return $this->belongsTo(Flipbook::class)->withoutGlobalScopes();
    }


    /**
     * Relación con User
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
