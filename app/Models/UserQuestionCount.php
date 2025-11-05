<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserQuestionCount extends Model
{

    protected $fillable = ['user_id', 'date', 'question_count'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
