<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use App\Models\Publication;
use App\Models\Category;
use App\Models\ActivationKey;
use App\Models\User;
use App\Models\Order;
use App\Models\Purchasable;
use App\Models\Carrito;

class Flipbook extends Model
{
    use HasFactory;

    /**
     * Atributos asignables masivamente.
     */
    protected $fillable = [
        'title',
        'slug',
        'description',
        'price',
        'file_path',
        'cover_image',
        'category_id',
        'publication_id',
        'demo_path',
        'encryption_key',
        'iv',
        'pubid',
        'certificate',
        'activation_code',
        'activation_url',
        'exe_pc_path',
        'exe_usb_path',
        'technical_info',
    ];

    /**
     * Atributos ocultos para serialización.
     */
    protected $hidden = [
        'encryption_key',
        'iv',
        'pubid',
        'certificate',
        'activation_url',
    ];

    /**
     * Hook único para generación automática de slug y certificado.
     */
    protected static function booted()
    {
        static::saving(function ($flipbook) {
            // Generar o regenerar slug si está vacío o cambió título/descripcion
            if (
                empty($flipbook->slug) ||
                $flipbook->isDirty('description') ||
                $flipbook->isDirty('title')
            ) {
                $cleanDesc = trim(preg_replace('/\s+/u', ' ', strip_tags($flipbook->description)));
                $baseText  = Str::words($cleanDesc ?: $flipbook->title, 10, '');
                $baseSlug  = Str::slug($baseText);

                $slug = $baseSlug;
                $i    = 2;
                while (
                    static::where('slug', $slug)
                          ->where('id', '!=', $flipbook->id)
                          ->exists()
                ) {
                    $slug = "{$baseSlug}-{$i}";
                    $i++;
                }
                $flipbook->slug = $slug;
            }

            // Generar certificado si no existe
            if (empty($flipbook->certificate)) {
                $flipbook->certificate = strtoupper(Str::random(16));
            }
        });
    }

    /**
     * Scope para la publicación actual (subdominio).
     */
    public function scopeForCurrentPublication($query)
    {
        if ($id = publication()?->id) {
            $query->where('publication_id', $id);
        }
    }

    /**
     * Relaciones
     */
    public function publication()
    {
        return $this->belongsTo(Publication::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function activationKeys()
    {
        return $this->hasMany(ActivationKey::class);
    }

    public function users()
    {
        return $this->morphToMany(
            User::class,
            'purchasable',
            'order_purchasable_item',
            'purchasable_id',
            'order_id'
        )->withTimestamps();
    }

    public function orders()
    {
        return $this->morphToMany(
            Order::class,
            'purchasable',
            'order_purchasable_item'
        )->withPivot('quantity')
         ->withTimestamps();
    }

    public function purchasable()
    {
        return $this->morphOne(Purchasable::class, 'purchasable');
    }

    public function carrito()
    {
        return $this->morphMany(Carrito::class, 'purchasable');
    }

    /**
     * Helpers
     */
    public function isDemo()
    {
        return !empty($this->demo_path);
    }

    public static function getLatestDemos($limit = 5)
    {
        return self::whereNotNull('demo_path')
                   ->latest()
                   ->take($limit)
                   ->get();
    }

    public static function getLatestProductionFlipbooks($limit = 5)
    {
        return self::whereNull('demo_path')
                   ->latest()
                   ->take($limit)
                   ->get();
    }

    /**
     * Attribute accessors
     */
    public function getDemoUrlAttribute()
    {
        return $this->demo_path
            ? asset('storage/' . $this->demo_path)
            : null;
    }

    public function hasExecutables()
    {
        return !empty($this->exe_pc_path) || !empty($this->exe_usb_path);
    }

    public function getExecutableUrls()
    {
        return [
            'pc'  => $this->exe_pc_path  ? asset('storage/' . $this->exe_pc_path)  : null,
            'usb' => $this->exe_usb_path ? asset('storage/' . $this->exe_usb_path) : null,
        ];
    }

    /** Scope para filtrar por publicación para la app móvil */
    public function scopeForPublication($query, $publicationId)
    {
        return $query->where('publication_id', $publicationId);
    }


    /**
     * Usuarios que poseen este flipbook (compra, suscripción o asignación manual),
     * según la tabla pivote flipbook_user.
     */
    public function owners()
    {
        return $this->belongsToMany(
            User::class,
            'flipbook_user',   // tabla pivote
            'flipbook_id',     // clave en la tabla pivote
            'user_id'          // clave del usuario
        )
        ->withPivot('source')  // indica si fue por purchase, subscription o manual
        ->withTimestamps();
    }



}
