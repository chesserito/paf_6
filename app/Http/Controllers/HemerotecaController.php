<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\Flipbook;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Publication;
use App\Models\ActivationKey;
use Illuminate\Support\Facades\Log;


class HemerotecaController extends Controller
{
    // Método para verificar suscripción activa
    private function ensureActiveSubscription($user)
    {
        $activeSubscription = $user->subscription()
            ->where('status', 'active')
            ->where('end_date', '>', now())
            ->first();

        return $activeSubscription ? true : false;
    }

    // Método para mostrar la vista de la Hemeroteca
    public function index(Request $request)
    {
        $user = $request->user();

        // Verifica si tiene suscripciones activas
        $subscriptions = $user->subscriptions()
            ->where('status', 'active')
            ->where('end_date', '>', now())
            ->with('subscriptionPlan.publication')
            ->get();

        if ($subscriptions->isEmpty()) {
            return redirect()->route('dashboard')->with('error', 'No tienes suscripciones activas.');
        }

        // Obtiene los ID de publicaciones a las que está suscrito
        $publicationIds = $subscriptions->pluck('subscriptionPlan.publication_id')->filter()->unique();

        // Obtiene los años con flipbooks por publicación (últimos 5 años)
        $yearsByPublication = Flipbook::selectRaw('publication_id, YEAR(created_at) as year')
            ->whereIn('publication_id', $publicationIds)
            ->whereNotNull('file_path') // Solo flipbooks completos
            ->whereYear('created_at', '<', now()->year)
            ->groupBy('publication_id', 'year')
            ->orderBy('year', 'desc')
            ->get()
            ->groupBy('publication_id')
            ->map(function ($items, $pubId) {
                $publication = optional($items->first()->publication); // Asegura nombre
                return [
                    'publication' => $publication->name ?? "Desconocida",
                    'years'       => $items->pluck('year')->unique()->values(),
                ];
            });

        return Inertia::render('User/Hemeroteca', [
            'yearsByPublication' => $yearsByPublication,
        ]);
    }


    // Mostrar flipbooks por año 
    public function getFlipbooksByYear(Request $request, $year)
    {
        if (!is_numeric($year) || strlen($year) !== 4) {
            abort(404, 'Año no válido.');
        }

        $perPage = $request->input('per_page', 10);

        // Solo flipbooks de la publicación activa
        $flipbooks = Flipbook::forCurrentPublication()
            ->whereYear('created_at', $year)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return Inertia::render('User/FlipbooksByYear', [
            'year' => $year,
            'flipbooks' => $flipbooks
        ]);
    }

    //Mpetodo que muestra las revistas de suscripción al usuario
    public function getFlipbooksByYearOrCurrent(Request $request, $year = null)
    {
        $user = $request->user();

        if (!$this->ensureActiveSubscription($user)) {
            return redirect()->route('dashboard')
                ->with('error', 'No tienes una suscripción activa.');
        }

        $perPage = $request->input('per_page', 10);

        // Recuperar todas las suscripciones activas del usuario
        $subs = $user->subscriptions()
            ->where('status', 'active')
            ->where('end_date', '>', now())
            ->with('subscriptionPlan.publication')
            ->get();

        // Detectar la publicación activa (por dominio/subdominio)
        $activePublication = publication();

        // Buscar la suscripción correspondiente a la publicación activa
        $selectedSubscription = $subs->first(fn($sub) =>
            $activePublication && $sub->subscriptionPlan->publication_id === $activePublication->id
        ) ?? $subs->first();

        // Si no hay ninguna suscripción válida
        if (!$selectedSubscription) {
            return redirect()->route('dashboard')
                ->with('error', 'No se encontró una suscripción activa válida.');
        }

        // Obtener claves de activación del usuario
        $userKeys = ActivationKey::where('user_id', $user->id)
            ->whereIn('source', ['subscription', 'manual', 'purchase'])
            ->with(['flipbook' => fn($q) => $q->withoutGlobalScopes()])
            ->get()
            ->filter(fn($k) => $k->flipbook)
            ->keyBy('flipbook_id');

        // Mostrar flipbooks por publicación (no por fechas)
        $flipbooks = Flipbook::where('publication_id', $selectedSubscription->subscriptionPlan->publication_id)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        $flipbooks->getCollection()->transform(function ($flip) use ($userKeys) {
            $key = $userKeys->get($flip->id);
            $hasKey = $key !== null;

            $flip->has_activation_key = $hasKey;
            $flip->activation_key     = $key?->key;
            $flip->exe_pc_url         = $hasKey && $flip->exe_pc_path ? asset("storage/{$flip->exe_pc_path}") : null;
            $flip->exe_usb_url        = $hasKey && $flip->exe_usb_path ? asset("storage/{$flip->exe_usb_path}") : null;

            return $flip;
        });

        return Inertia::render('User/Suscripcion', [
            'year' => $year,
            'subscriptionFlipbooks' => $flipbooks,
            'subscriptions' => $subs->map(fn($s) => [
                'id'          => $s->id,
                'name'        => $s->subscriptionPlan->name ?? 'Desconocido',
                'publication' => $s->subscriptionPlan->publication->name ?? 'Sin publicación',
                'end_date'    => \Carbon\Carbon::parse($s->end_date)->format('Y-m-d'),
            ]),
            'selectedId' => $selectedSubscription->id,
            'subscription' => [
                'id' => $selectedSubscription->id,
                'subscription_plan' => [
                    'id'   => $selectedSubscription->subscriptionPlan->id,
                    'name' => $selectedSubscription->subscriptionPlan->name,
                ],
                'end_date' => \Carbon\Carbon::parse($selectedSubscription->end_date)->format('Y-m-d'),
            ],
        ]);
    }





 // Mostrar las suscripciones al usuario
public function selectSubscriptionFlipbooks(Request $request)
{
    $user = $request->user();

    // 1) Obtener todas las suscripciones activas del usuario
    $subscriptions = $user->subscriptions()
        ->where('status', 'active')
        ->where('end_date', '>', now())
        ->with('subscriptionPlan.publication')
        ->get();

    if ($subscriptions->isEmpty()) {
        return redirect()->route('dashboard')
                         ->with('error', 'No tienes suscripciones activas.');
    }

    // 2) Determinar la suscripción seleccionada (desde query o por defecto)
    $selectedId = $request->input('subscription_id', $subscriptions->first()->id);
    $selected = $subscriptions->firstWhere('id', $selectedId);

    if (! $selected) {
        abort(404, 'Suscripción seleccionada no encontrada.');
    }

    logger()->info('📚 Suscripción cargada', [
        'user_id' => $user->id,
        'selected_id' => $selected->id,
        'plan' => $selected->subscriptionPlan->name ?? 'Desconocido',
        'publication_id' => $selected->subscriptionPlan->publication_id ?? null,
    ]);

    // 3) Obtener flipbooks relacionados con la publicación del plan
    $planPubId = $selected->subscriptionPlan->publication_id;

    $flipbooks = Flipbook::where('publication_id', $planPubId)
        ->orderByDesc('created_at')
        ->paginate(9)
        ->withQueryString();

    // Obtener claves del usuario
    $userKeys = ActivationKey::where('user_id', $user->id)
        ->whereIn('source', ['subscription', 'manual', 'purchase'])
        ->with('flipbook')
        ->get()
        ->keyBy('flipbook_id');

    // Enriquecer flipbooks con info de activación
    $flipbooks->getCollection()->transform(function ($flip) use ($userKeys) {
        $key = $userKeys->get($flip->id);
        $hasKey = !is_null($key);

        $flip->has_activation_key = $hasKey;
        $flip->activation_key = $key?->key;
        $flip->exe_pc_url = $hasKey && $flip->exe_pc_path ? asset("storage/{$flip->exe_pc_path}") : null;
        $flip->exe_usb_url = $hasKey && $flip->exe_usb_path ? asset("storage/{$flip->exe_usb_path}") : null;

        return $flip;
    });

    // 4) Enviar a la vista
    return Inertia::render('User/Suscripcion', [
        'subscriptions' => $subscriptions->map(fn($s) => [
            'id'          => $s->id,
            'name'        => $s->subscriptionPlan->name,
            'publication' => $s->subscriptionPlan->publication?->name ?? 'Global',
            'end_date'    => \Carbon\Carbon::parse($s->end_date)->toDateString(),
        ]),
        'selectedId' => $selectedId,
        'subscription' => [
            'id' => $selected->id,
            'subscription_plan' => [
                'id'   => $selected->subscriptionPlan->id,
                'name' => $selected->subscriptionPlan->name,
            ],
            'end_date' => \Carbon\Carbon::parse($selected->end_date)->toDateString(),
        ],
        'filters' => [
            'subscription_id' => $selectedId,
        ],
        'subscriptionFlipbooks' => $flipbooks,
    ]);
}



    public function getFlipbooksByPublicationAndYear(Request $request, $publicationId, $year)
    {
        $user = $request->user();

        if (!is_numeric($year) || strlen($year) !== 4) {
            abort(404, 'Año no válido.');
        }

        // Verifica acceso del usuario
        $hasAccess = $user->subscriptions()
            ->where('status', 'active')
            ->where('end_date', '>', now())
            ->whereHas('subscriptionPlan', function ($q) use ($publicationId) {
                $q->where('publication_id', $publicationId);
            })
            ->exists();

        if (!$hasAccess) {
            return redirect()->route('hemeroteca.index')
                            ->with('error', 'No tienes acceso a esta publicación.');
        }

        // Cargar nombre de la publicación
        $publication = Publication::findOrFail($publicationId);

        $perPage = $request->input('per_page', 10);

        $flipbooks = Flipbook::where('publication_id', $publicationId)
            ->whereYear('created_at', $year)
            ->whereNotNull('file_path')
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return Inertia::render('User/FlipbooksByYear', [
            'year' => $year,
            'publicationName' => $publication->name,
            'flipbooks' => $flipbooks,
        ]);
    }




}
