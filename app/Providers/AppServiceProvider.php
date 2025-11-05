<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Inertia\Inertia;
use App\Models\Publication;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Prefetch de Vite (opcional, solo si usas Vite)
        if (method_exists(Vite::class, 'prefetch')) {
            Vite::prefetch(concurrency: 3);
        }

        // Compartir variables globales con Inertia
        Inertia::share([
            // CSRF token
            'csrfToken' => fn() => csrf_token(),

            // Lista de publicaciones activas para el dropdown del layout
            'publications' => Publication::where('active', 1)
                ->select('id', 'name', 'subdomain')
                ->get()
                ->map(fn($pub) => $pub->only('id', 'name', 'subdomain')),

            // Datos de la publicación actual (bound en middleware DetectPublication)
            'currentPublication' => function () {
                if (app()->bound('active_publication')) {
                    return optional(app('active_publication'))->only('id', 'name', 'logo_path', 'subdomain', 'slug', 'home_component');
                }
                return null;
            },

        ]);

        // Si quieres cargar rutas adicionales de forma condicional
        $this->app['router']->group(['namespace' => 'App\Http\Controllers'], function () {
            $apiFlutter = base_path('routes/api_flutter.php');
            if (file_exists($apiFlutter)) {
                require $apiFlutter;
            }
        });

        // Forzar HTTPS en producción (descomenta si lo necesitas)
        if (config('app.env') !== 'local') {
            // URL::forceScheme('https');
        }
    }
}
