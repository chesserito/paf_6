<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\EmailTracking; // Importar el modelo

class MagazineAssignedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $isNewUser;
    public $password;
    public $activationKey; // Datos de la revista asignada
    public $emailId;
    public $trackingUrl;

    /**
     * Constructor.
     *
     * @param mixed $user
     * @param bool $isNewUser Indica si se trata de un usuario recién creado
     * @param string|null $password La contraseña generada (si es usuario nuevo)
     * @param array|null $activationKey Datos de la revista asignada
     */
    public function __construct($user, bool $isNewUser = false, $password = null, $activationKey = null)
    {
        $this->user = $user;
        $this->isNewUser = $isNewUser;
        $this->password = $password;
        $this->activationKey = $activationKey;

        // Generar un identificador único para el rastreo del correo
        $this->emailId = uniqid();

        // URL de rastreo
        $this->trackingUrl = url('/track-email');

        // Guardar en la base de datos que el correo ha sido enviado
        EmailTracking::create([
            'email'      => $this->user->email,
            'email_id'   => $this->emailId,
            'blade_name' => 'magazine_assigned', // Nombre de la vista Blade
            'sent_at'    => now(), // Marca la fecha y hora de envío
        ]);
    }

    public function build()
    {
        return $this->subject('Se te ha asignado una revista electrónica')
                    ->view('emails.magazine_assigned')
                    ->with([
                        'emailId' => $this->emailId,
                        'trackingUrl' => $this->trackingUrl,
                        'email' => $this->user->email,
                    ]);
    }
}
