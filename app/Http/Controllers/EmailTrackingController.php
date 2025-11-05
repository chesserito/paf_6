<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\EmailTracking;

class EmailTrackingController extends Controller
{
    public function track(Request $request)
    {
        $email = $request->query('email');
        $emailId = $request->query('id');

        if ($email && $emailId) {
            EmailTracking::updateOrCreate(
                ['email' => $email, 'email_id' => $emailId],
                ['opened_at' => now()]
            );
        }

        return response()->make(
            base64_decode('R0lGODlhAQABAPAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'), 
            200, 
            ['Content-Type' => 'image/gif']
        );
    }

    public function getEmails(Request $request)
    {
        // Recoger parámetros
        $search = $request->input('search');     // Para email o bladeName
        $limit  = $request->input('limit', 10);  // Por defecto 10
        $page   = $request->input('page', 1);
    
        // Construir consulta
        $query = EmailTracking::query();
    
        if ($search) {
            // Buscar en email o en 'blade_name' (por ejemplo)
            $query->where('email', 'like', "%$search%")
                  ->orWhere('blade_name', 'like', "%$search%");
        }
    
        // Ordenar por fecha de creación, descendente
        $query->orderBy('created_at', 'desc');
    
        // Paginación manual (o usar length-aware pagination)
        $total = $query->count();
        $results = $query->skip(($page - 1) * $limit)
                         ->take($limit)
                         ->get();
    
        // Retornar estructura con correos y datos para la paginación
        return response()->json([
            'data'  => $results,
            'total' => $total,
            'page'  => (int)$page,
            'limit' => (int)$limit,
        ]);
    }

    public function resendEmail(Request $request, $id)
    {
        // Lógica para reenviar el correo
        // Por ejemplo:
        $emailRecord = EmailTracking::findOrFail($id);
        
        // Haz lo que necesites para "reenviar" (simulación)
        // Ejemplo rápido:
        return response()->json([
            'success' => true,
            'message' => "Correo #{$id} reenviado",
        ]);
    }

    
}
