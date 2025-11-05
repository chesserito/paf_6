<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Publication;
use Illuminate\Support\Str;
use Inertia\Inertia;

class DetectPublication
{
    /**  dominio que usas en prod  –– cámbialo si es otro  */
    private const PROD_DOMAIN = 'revistapaf.com';

    /**  hosts que contarán como “localhost” en desarrollo   */
    private const LOCAL_HOSTS = ['127.0.0.1', 'localhost'];

    /**
     * Rutas que serán excluidas del filtro de publicación activa
     */
    private array $excludedRoutes = [
        'subscription.flipbooks',  // Nombre de ruta para /subscription-flipbooks
        'hemeroteca.index',        // Ruta para /hemeroteca
        'tienda.flipbooks',        // Ruta para /tienda (ajusta al nombre correcto)
        'claves',                  // Ruta para claves
        'suscripciones.seleccionar', // Ruta para seleccionar suscripción
        'suscripciones.publicacion',
        'suscripciones.index',
        'suscripciones.show',
        'suscripciones.addToCart',
        'payment.subscription.success',
        'subscription.payment',
        'hemeroteca.year',

        // agrega más nombres de ruta aquí si quieres excluirlos
    ];

    public function handle($request, Closure $next)
    {
        // Si la ruta actual está en la lista de exclusión, no aplicamos filtro
        foreach ($this->excludedRoutes as $excludedRoute) {
            if ($request->routeIs($excludedRoute)) {
                return $next($request);
            }
        }

        $host      = $request->getHost();          // p. ej.  talleres.revistapaf.local
        $subdomain = Str::before($host, '.');      //  talleres

        // 1️⃣  intenta con el subdominio (sólo si no es raíz)
        $publication = ($subdomain !== 'revistapaf')
            ? Publication::where('subdomain', $subdomain)
                ->where('active', true)
                ->first()
            : null;

        // 2️⃣  si no existe, usa la default
        $publication ??= Publication::where('is_default', true)->first();

        abort_unless($publication, 404, 'Publicación no encontrada');
        $this->bind($publication);

        return $next($request);
    }

    /**  Registra la publicación en el contenedor e Inertia  */
    private function bind(Publication $publication): void
    {
        $baseUrl = request()->getSchemeAndHttpHost();

        app()->instance('active_publication', $publication);

        Inertia::share('activePublication', [
            'id'   => $publication->id,
            'name' => $publication->name,
            'logo' => $publication->logo_path,
            'slug' => $publication->slug,
        ]);

        Inertia::share('baseUrl', $baseUrl); // Compartimos la base URL

        view()->share('active_publication', $publication);
    }

}
