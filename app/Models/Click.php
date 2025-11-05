<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Click extends Model
{
    protected $fillable = ['campaign_id'];

    public function campaign()
    {
        return $this->belongsTo(Campaign::class);
    }
}
