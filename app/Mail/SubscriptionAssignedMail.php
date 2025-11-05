<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\EmailTracking;
use App\Models\User;
use App\Models\Subscription;

class SubscriptionAssignedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;          // Instancia de User
    public $subscription;  // Instancia de Subscription
    public $isNewUser;     // Boolean: si es un usuario recién creado
    public $password;      // Contraseña recién generada (solo si es nuevo)
    public $activationKey; // Datos de la clave de activación (flipbook_title, activation_key)
    public $trackingUrl;   // URL para el píxel de rastreo
    public $emailId;       // ID único para rastreo

    /**
     * Constructor.
     * 
     * @param User         $user
     * @param Subscription $subscription
     * @param bool         $isNewUser
     * @param string|null  $password
     * @param array|null   $activationKey
     */
    public function __construct(User $user, Subscription $subscription, bool $isNewUser = false, $password = null, $activationKey = null)
    {
        $this->user = $user;
        $this->subscription = $subscription;
        $this->isNewUser = $isNewUser;
        $this->password = $password;
        $this->activationKey = $activationKey;

        // Generar un ID único para rastrear este correo
        $this->emailId = uniqid();

        // URL del píxel de rastreo
        $this->trackingUrl = url('/track-email');

        // Guardar en la base de datos que el correo ha sido enviado
        EmailTracking::create([
            'email'      => $this->user->email,
            'email_id'   => $this->emailId,
            'blade_name' => 'subscription_assigned', // Nombre de la vista Blade
            'sent_at'    => now(), // Fecha y hora de envío
        ]);
    }

    public function build()
    {
        return $this->subject('Se te ha asignado una suscripción')
                    ->view('emails.subscription_assigned')
                    ->with([
                        'userName'      => $this->user->name,
                        'email'         => $this->user->email,
                        'password'      => $this->password,
                        'activationKey' => $this->activationKey,
                        'trackingUrl'   => $this->trackingUrl,
                        'emailId'       => $this->emailId,
                    ]);
    }
}
