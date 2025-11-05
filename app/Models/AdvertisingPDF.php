<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdvertisingPDF extends Model
{

    protected $table = 'advertising_pdfs'; 
    
    protected $fillable = ['campaign_id', 'filename', 'original_filename'];

    public function campaign()
    {
        return $this->belongsTo(Campaign::class);
    }
}
