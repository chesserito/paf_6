<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\EmailTracking; // Importar el modelo

class ResendCredentialsMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $password;
    public $activationKeys;
    public $trackingUrl;
    public $emailId;

    /**
     * Constructor del correo.
     *
     * @param mixed $user
     * @param string $password Nueva contraseña generada
     * @param array $activationKeys Claves de activación asociadas
     */
    public function __construct($user, $password, $activationKeys)
    {
        $this->user = $user;
        $this->password = $password;
        $this->activationKeys = $activationKeys;

        // Generar un ID único para rastrear este correo
        $this->emailId = uniqid();

        // URL del píxel de rastreo
        $this->trackingUrl = url('/track-email');

        // Guardar en la base de datos que el correo ha sido enviado
        EmailTracking::create([
            'email'      => $this->user->email,
            'email_id'   => $this->emailId,
            'blade_name' => 'resend_credentials', // Nombre de la vista Blade
            'sent_at'    => now(), // Fecha y hora de envío
        ]);
    }

    /**
     * Construcción del correo.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject('Tus nuevas credenciales y claves de activación')
                    ->view('emails.resend_credentials')
                    ->with([
                        'userName' => $this->user->name,
                        'email' => $this->user->email,
                        'password' => $this->password,
                        'activationKeys' => $this->activationKeys,
                        'trackingUrl' => $this->trackingUrl,
                        'emailId' => $this->emailId,
                    ]);
    }
}
