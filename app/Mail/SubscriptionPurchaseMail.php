<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\EmailTracking;

class SubscriptionPurchaseMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $subscriptionDetails;
    public $activationKey;
    public $trackingUrl;
    public $emailId;

    /**
     * Constructor del correo.
     *
     * @param mixed $user
     * @param array $subscriptionDetails Detalles de la suscripción comprada
     * @param array|null $activationKey Clave de activación asociada
     */
    public function __construct($user, $subscriptionDetails, $activationKey = null)
    {
        $this->user = $user;
        $this->subscriptionDetails = $subscriptionDetails;
        $this->activationKey = $activationKey;

        // Generar un ID único para rastrear este correo
        $this->emailId = uniqid();

        // URL del píxel de rastreo
        $this->trackingUrl = url('/track-email');

        // Guardar en la base de datos que el correo ha sido enviado
        EmailTracking::create([
            'email'      => $this->user->email,
            'email_id'   => $this->emailId,
            'blade_name' => 'subscription_purchase', // Nombre de la vista Blade
            'sent_at'    => now(), // Fecha y hora de envío
        ]);
    }

    public function build()
    {
        return $this->subject('Detalles de tu suscripción y revista electrónica')
                    ->view('emails.subscription_purchase')
                    ->with([
                        'userName' => $this->user->name,
                        'email' => $this->user->email,
                        'subscriptionDetails' => $this->subscriptionDetails,
                        'activationKey' => $this->activationKey,
                        'trackingUrl' => $this->trackingUrl,
                        'emailId' => $this->emailId,
                    ]);
    }
}
