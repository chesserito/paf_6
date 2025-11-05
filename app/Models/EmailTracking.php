<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmailTracking extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'email',
        'email_id',
        'opened_at',
        'blade_name',
        'sent_at',
    ];
    
}
