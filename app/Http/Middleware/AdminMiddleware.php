<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle($request, Closure $next): Response
    {
        // Verificar si el usuario es administrador usando el campo is_admin
        if (!auth()->user() || !auth()->user()->is_admin) {
            return redirect('/'); // Redirige si no es admin o no está autenticado
        }

        return $next($request);
    }
}

