<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

use Carbon\Carbon;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $request->user() ? $request->user()->only(['id', 'name', 'email']) : null,
                'role' => $request->user()?->role,
            ],

            // ✅ Lista de suscripciones activas del usuario
            'subscriptions' => fn () => $request->user()
                ? $request->user()->subscriptions()
                    ->where('status', 'active')
                    ->where('end_date', '>', now())
                    ->with('subscriptionPlan.publication')
                    ->get()
                : [],

            // ✅ Bandera booleana: ¿el usuario tiene al menos una suscripción activa?
            'isSubscribed' => fn () => $request->user()
                && $request->user()->subscriptions()
                    ->where('status', 'active')
                    ->where('end_date', '>', now())
                    ->exists(),

            // ✅ Flash messages
            'flash' => [
                'success' => $request->session()->get('success'),
                'error'   => $request->session()->get('error'),
            ],
        ]);
    }

      
    
}
