<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Consulta;
use App\Mail\ConsultaMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;
use App\Models\User;
use App\Models\Subscription;


class ConsultaController extends Controller
{


    public function enviarConsulta(Request $request)
    {
        $user = $request->user();

        $rules = [
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
        ];

        if (!$user) {
            $rules = array_merge($rules, [
                'name' => 'required|string|max:255',
                'phone' => 'required|string|max:20',
                'email' => 'required|email|max:255',
                'recaptcha_token' => 'required',
            ]);
        }

        $validatedData = $request->validate($rules);

        // Validación reCAPTCHA solo si es invitado
        if (!$user) {
            $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => config('services.recaptcha.secret_key'),
                'response' => $request->recaptcha_token,
            ]);

            $body = $response->json();
            if (!$body['success'] || $body['score'] < 0.5) {
                return back()->withErrors(['recaptcha' => 'Error de reCAPTCHA, inténtelo de nuevo.']);
            }
        }

        $senderName  = $user ? $user->name : $validatedData['name'];
        $senderPhone = $user ? ($user->phone ?? 'No proporcionado') : $validatedData['phone'];
        $senderEmail = $user ? $user->email : $validatedData['email'];

        // ❌ No registrar si el correo ya existe en usuarios suscriptores
        $isSubscriber = User::where('email', $senderEmail)
            ->whereHas('subscriptions', function ($q) {
                $q->where('status', 'active')
                ->where('end_date', '>', now());
            })->exists();

        if ($isSubscriber) {
            return back()->with('success', 'Gracias por tu consulta. Ya eres suscriptor, tu consulta se procesará directamente.');
        }

        // ❌ No registrar duplicados de consultas anteriores
        $exists = \App\Models\Consulta::where('email', $senderEmail)->exists();
        if ($exists) {
            return back()->with('success', 'Ya hemos recibido tu consulta, pronto te contactaremos.');
        }

        // ✅ Guardar solo si es nuevo y no suscriptor
        Consulta::create([
            'name'  => $senderName,
            'phone' => $senderPhone,
            'email' => $senderEmail,
        ]);

        $mailData = [
            'name'    => $senderName,
            'phone'   => $senderPhone,
            'email'   => $senderEmail,
            'subject' => $validatedData['subject'],
            'message' => $validatedData['message'],
        ];

        Mail::send(new \App\Mail\ConsultaMail($mailData));

        return back()->with('success', 'Consulta enviada correctamente.');
    }

        
        

    public function obtenerConsultas()
    {
        // Obtener todos los correos de suscriptores activos
        $suscriptores = User::whereHas('subscriptions', function ($q) {
            $q->where('status', 'active')
            ->where('end_date', '>', now());
        })->pluck('email')->toArray();

        // Obtener las consultas (sin modificar la tabla)
        $consultas = Consulta::latest()->get()
            ->unique('email') // 🔹 evita duplicados por correo
            ->reject(function ($consulta) use ($suscriptores) {
                return in_array($consulta->email, $suscriptores); // 🔹 excluye suscriptores
            })
            ->values(); // 🔹 reindexa el array para Inertia/JSON limpio

        return response()->json($consultas);
    }


    public function index()
    {
        $suscriptores = User::whereHas('subscriptions', function ($q) {
            $q->where('status', 'active')
            ->where('end_date', '>', now());
        })->pluck('email')->toArray();

        $consultas = Consulta::latest()->get()
            ->unique('email')
            ->reject(function ($consulta) use ($suscriptores) {
                return in_array($consulta->email, $suscriptores);
            })
            ->values();

        return Inertia::render('Admin/Consultas/Index', [
            'consultas' => $consultas,
        ]);
    }

    public function exportCsv()
    {
        $suscriptores = User::whereHas('subscriptions', function ($q) {
            $q->where('status', 'active')->where('end_date', '>', now());
        })->pluck('email');

        $consultas = Consulta::whereNotIn('email', $suscriptores)
            ->distinct('email')
            ->orderByDesc('id')
            ->get(['name', 'phone', 'email']);

        $filename = 'consultas_' . date('Y-m-d_H-i-s') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $columns = ['Nombre', 'Teléfono', 'Email'];

        $callback = function() use ($consultas, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            foreach ($consultas as $consulta) {
                fputcsv($file, [$consulta->name, $consulta->phone, $consulta->email]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

}
