<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Category extends Model
{
    use HasFactory;

    /**
     * Campos que pueden ser asignados masivamente.
     */
    protected $fillable = ['name', 'publication_id',  'slug',];


    protected static function booted()
    {
        static::saving(function ($cat) {
            if (empty($cat->slug) || Str::slug($cat->name) !== $cat->slug) {
                $cat->slug = Str::slug($cat->name);
            }
        });
    }

    /**
     * Relación con los flipbooks de esta categoría.
     */
    public function flipbooks()
    {
        return $this->hasMany(Flipbook::class);
    }

    /**
     * Relación con la publicación a la que pertenece.
     */
    public function publication()
    {
        return $this->belongsTo(Publication::class);
    }

    /**
     * Scope para filtrar por la publicación activa (según subdominio detectado).
     */
    public function scopeForCurrentPublication($query)
    {
        if ($id = publication()?->id) {
            $query->where('publication_id', $id);
        }
    }
}
