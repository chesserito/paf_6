<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\BillingDocumentsReceived;
use Illuminate\Support\Facades\Auth;

class UserBillingController extends Controller
{
    public function upload(Request $request)
    {
        $request->validate([
            'order_id' => 'nullable|exists:orders,id',
            'pdf_constancia' => 'required|file|mimes:pdf|max:5120',
            'comprobante_pago' => 'nullable|file|mimes:pdf,jpeg,png,jpg|max:5120',
        ]);

        $user = Auth::user();

        $data = [
            'user' => $user,
            'order_id' => $request->input('order_id'),
        ];

        // Guardar archivos en storage temporal
        $pdfPath = $request->file('pdf_constancia')->store('billing_docs/' . $user->id, 'private');
        $data['pdf_constancia_path'] = $pdfPath;

        if ($request->hasFile('comprobante_pago')) {
            $comprobantePath = $request->file('comprobante_pago')->store('billing_docs/' . $user->id, 'private');
            $data['comprobante_pago_path'] = $comprobantePath;
        }

        // Enviar mail notificando al admin o a quien corresponda
        Mail::to('facturacion@tusitio.com')->send(new BillingDocumentsReceived($data));

        return back()->with('success', 'Documentos enviados correctamente.');
    }
}
