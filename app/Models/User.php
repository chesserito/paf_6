<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Carbon\Carbon;

use App\Models\UserChat;
use App\Models\Subscription;
use App\Models\Order;
use App\Models\Carrito;
use App\Models\Flipbook;
use App\Models\SubscriptionPlan;

use App\Notifications\CustomResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * Atributos que se pueden asignar masivamente.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'email_verified_at',
        'password_changed',
    ];

    /**
     * Atributos ocultos para serialización.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Casts para atributos especiales.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password_changed'  => 'boolean',
        'password'          => 'hashed',
    ];

    /**
     * Relaciones y notificaciones existentes...
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new CustomResetPasswordNotification($token));
    }

    public function sendEmailVerificationNotification()
    {
        $this->notify(new VerifyEmailNotification());
    }

    public function subscription()
    {
        return $this->hasOne(Subscription::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function carrito()
    {
        return $this->hasMany(Carrito::class);
    }

    /**
     * Flipbooks que vienen de un pedido (la relación polymorphic original).
     */
    public function flipbooks()
    {
        return $this->morphedByMany(
            Flipbook::class,
            'purchasable',
            'order_purchasable_item',
            'purchasable_id'
        )->withTimestamps();
    }

    /**
     * Flipbooks “poseídos” por el usuario (compra directa, suscripción o manual),
     * guardados en la nueva tabla pivot flipbook_user.
     */
    public function ownedFlipbooks()
    {
        return $this->belongsToMany(
            Flipbook::class,
            'flipbook_user',    // la tabla pivote que acabas de crear
            'user_id',
            'flipbook_id'
        )
        ->withPivot('source')  // si quieres el origen: purchase, subscription, manual
        ->withTimestamps();
    }

    //Método para impresión
    public function purchasedFlipbooks()  
    {
        return $this->morphedByMany(
            Flipbook::class,
            'purchasable',
            'order_purchasable_item',
            'purchasable_id'
        )->withTimestamps();
    }

    public function chats()
    {
        return $this->hasMany(UserChat::class);
    }

    /**
     * Devuelve la suscripción activa del usuario.
     *
     * @return Subscription|null
     */
    public function activeSubscription(): ?Subscription
    {
        return $this->subscription()
            ->where('status', 'active')
            ->where('end_date', '>', Carbon::now())
            ->with('subscriptionPlan')
            ->first();
    }

    /**
     * Verifica si el usuario tiene cualquier suscripción activa.
     *
     * @return bool
     */
    public function hasActiveSubscription(): bool
    {
        return (bool) $this->activeSubscription();
    }

    /**
     * Verifica si la suscripción activa permite impresión.
     *
     * @return bool
     */
    public function hasActiveSubscriptionWithPrint(): bool
    {
        return optional($this->activeSubscription()?->subscriptionPlan)
            ->allowsPrint() ?? false;
    }

    /**
     * Verifica si la suscripción activa permite generación de claves.
     *
     * @return bool
     */
    public function hasActiveSubscriptionWithKeys(): bool
    {
        return optional($this->activeSubscription()?->subscriptionPlan)
            ->allowsActivationKeys() ?? false;
    }
}
