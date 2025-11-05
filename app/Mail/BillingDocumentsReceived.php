<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class BillingDocumentsReceived extends Mailable
{
    use Queueable, SerializesModels;

    public $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function build()
    {
        $orderId = $this->data['order']->id ?? null;
        $subject = $orderId
            ? "Solicitud de factura orden #{$orderId}"
            : "Nueva Constancia de Situación Fiscal recibida";

        $email = $this->view('emails.billing_documents')
            ->subject($subject)
            ->with('data', $this->data);

        $email->attach(Storage::disk('private')->path($this->data['pdf_constancia_path']), [
            'as' => 'ConstanciaSituacionFiscal.pdf',
            'mime' => 'application/pdf',
        ]);

        if (!empty($this->data['comprobante_pago_path'])) {
            $email->attach(Storage::disk('private')->path($this->data['comprobante_pago_path']));
        }

        return $email;
    }


}
