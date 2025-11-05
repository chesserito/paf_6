<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    protected $fillable = ['name', 'description', 'target_url'];


    public function pdfs()
    {
        return $this->hasMany(AdvertisingPDF::class);
    }

    public function clicks()
    {
        return $this->hasMany(Click::class);
    }
}
