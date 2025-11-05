<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class SubscriberMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        
        // Verificar si el usuario está autenticado
        if (!$user) {
            Log::warning('Acceso denegado: Usuario no autenticado.', [
                'ip_address' => $request->ip(),
                'url' => $request->url(),
            ]);

            return redirect('/login')->with('error', 'Necesitas iniciar sesión para acceder a esta página.');
        }

        // Verificar si el usuario tiene una suscripción activa
        $subscription = $user->subscription;

        if (!$subscription || $subscription->status !== 'active' || Carbon::parse($subscription->end_date)->isPast()) {
            Log::info('Acceso denegado: Usuario no tiene una suscripción activa.', [
                'user_id' => $user->id,
                'subscription_status' => $subscription ? $subscription->status : 'No tiene suscripción',
                'subscription_end_date' => $subscription ? $subscription->end_date : 'N/A',
            ]);

            return redirect('/subscriptions')->with('error', 'Necesitas una suscripción activa para acceder a esta página.');
        }

        Log::info('Acceso permitido: Usuario tiene una suscripción activa.', [
            'user_id' => $user->id,
            'subscription_status' => $subscription->status,
            'subscription_end_date' => $subscription->end_date,
        ]);

        return $next($request);
    }
}
