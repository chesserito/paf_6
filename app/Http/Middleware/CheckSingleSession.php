<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Inertia\Inertia;

class CheckSingleSession
{
    public function handle($request, Closure $next)
    {
        if (Auth::check()) {
            $user = Auth::user();

            // Verificar si el usuario tiene una sesión activa en otro dispositivo
            if ($user->session_id && $user->session_id !== session()->getId()) {
                // Cerrar la sesión actual en el dispositivo anterior
                Auth::logout();

                // Redirigir a la página de inicio de sesión usando Inertia
                return Inertia::location(route('login'));
            }
        }

        return $next($request);
    }
}