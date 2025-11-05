<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\EmailTracking; // Asegúrate de importar el modelo

class FlipbookPurchaseMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $purchasedMagazines;
    public $trackingUrl;
    public $emailId;

    /**
     * Constructor del correo.
     *
     * @param mixed $user
     * @param array $purchasedMagazines
     */
    public function __construct($user, $purchasedMagazines)
    {
        $this->user = $user;
        $this->purchasedMagazines = $purchasedMagazines;
        $this->emailId = uniqid(); // Genera un ID único para rastrear el correo
        $this->trackingUrl = url('/track-email'); // URL de rastreo

        // Guardar en la base de datos que el correo ha sido enviado
        EmailTracking::create([
            'email'      => $this->user->email,
            'email_id'   => $this->emailId,
            'blade_name' => 'flipbook_purchase', // Nombre de la vista Blade
            'sent_at'    => now(), // Marca la fecha y hora de envío
        ]);
    }

    public function build()
    {
        return $this->subject('¡Tu compra de revistas electrónicas está lista!')
                    ->view('emails.flipbook_purchase')
                    ->with([
                        'trackingUrl' => $this->trackingUrl,
                        'emailId'     => $this->emailId,
                        'email'      => $this->user->email,
                    ]);
    }
}
