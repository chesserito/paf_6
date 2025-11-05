<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserFlipbook extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'flipbook_id',
        'source',
        'expires_at',
    ];

    protected $dates = ['expires_at'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function flipbook()
    {
        return $this->belongsTo(Flipbook::class);
    }
}
