<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Inertia\Inertia;

use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Flipbook;
use App\Models\PrintPermission;
use App\Http\Controllers\ActivationController;
use App\Http\Controllers\PrintPermissionController;

class SubscriptionController extends Controller
{
    /**
     * Listar suscripciones filtradas por publicación actual.
     */
    public function index()
    {
        $subscriptions = Subscription::whereHas('subscriptionPlan', fn($q) => $q->forCurrentPublication())
            ->with('subscriptionPlan', 'user')
            ->get();

        return response()->json($subscriptions);
    }

    /**
     * Formulario para suscribirse (cliente).
     */
    public function create()
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        // Planes disponibles con sus propiedades
        $plans = SubscriptionPlan::forCurrentPublication()->get()->map(fn($plan) => [
            'id'                     => $plan->id,
            'name'                   => $plan->name,
            'tier'                   => $plan->tier,
            'price'                  => $plan->price,
            'duration'               => $plan->duration,
            'description'            => $plan->description,
            'includesPrint'          => $plan->allowsPrint(),
            'includesActivationKeys' => $plan->allowsActivationKeys(),
        ]);

        return Inertia::render('Subscriptions/Create', [
            'subscription_plans' => $plans,
        ]);
    }

    /**
     * Procesa la suscripción.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'subscription_plan_id' => 'required|exists:subscription_plans,id',
            'duration'             => 'required|integer|min:1',
        ]);

        $plan = SubscriptionPlan::forCurrentPublication()->findOrFail($data['subscription_plan_id']);

        // Verificar publicación
        if ($plan->publication_id !== publication()?->id) {
            abort(403, 'Plan inválido para esta publicación.');
        }

        $user = Auth::user();
        $totalCost = $plan->price * $data['duration'];

        // Aplicar descuentos si existen
        $discount = $plan->discounts->firstWhere('duration_months', $data['duration']);
        if ($discount) {
            $totalCost -= $totalCost * ($discount->discount_percentage / 100);
        }

        // Crear suscripción
        $subscription = $user->subscriptions()->create([
            'subscription_plan_id' => $plan->id,
            'start_date'           => Carbon::now(),
            'end_date'             => Carbon::now()->addMonths($data['duration']),
            'total_cost'           => $totalCost,
            'status'               => 'active',
        ]);

        // Lógica según características del plan
        if ($plan->allowsActivationKeys()) {
            (new ActivationController)->assignKeyToUserForSubscription($subscription);
        }

        if ($plan->allowsPrint()) {
            (new PrintPermissionController)->grantInitialPrints($subscription);
        }

        return redirect()->route('subscriptions.success', ['id' => $subscription->id]);
    }

    /**
     * Vista de éxito tras suscripción.
     */
    public function success($id)
    {
        $subscription = Subscription::with('subscriptionPlan')->findOrFail($id);
        return Inertia::render('Subscriptions/Success', compact('subscription'));
    }

    /**
     * Dashboard del usuario con datos de la suscripción.
     */
    public function showSubscription()
    {
        $user = Auth::user();
        $subscription = $user->activeSubscription();

        $data = [
            'auth' => ['user' => $user],
            'isSubscribed' => (bool) $subscription,
            'subscription' => null,
            'flipbooks' => [],
        ];

        if ($subscription) {
            $plan = $subscription->subscriptionPlan;
            $data['subscription'] = [
                'id'                     => $subscription->id,
                'start_date'             => $subscription->start_date,
                'end_date'               => $subscription->end_date,
                'status'                 => $subscription->status,
                'total_cost'             => $subscription->total_cost,
                'subscription_plan'      => [
                    'id'                     => $plan->id,
                    'name'                   => $plan->name,
                    'tier'                   => $plan->tier,
                    'duration'               => $plan->duration,
                    'price'                  => $plan->price,
                    'description'            => $plan->description,
                    'includesPrint'          => $plan->allowsPrint(),
                    'includesActivationKeys' => $plan->allowsActivationKeys(),
                ],
            ];

            // Flipbooks disponibles según suscripción
            $flipbooks = Flipbook::forCurrentPublication()
                ->whereNull('demo_path')
                ->get()
                ->map(fn($fb) => [
                    'id'               => $fb->id,
                    'title'            => $fb->title,
                    'cover_image'      => $fb->cover_image,
                    'prints_allowed'   => $user->hasActiveSubscriptionWithPrint() ? 5 : 0,
                    'prints_remaining' => $user->hasActiveSubscriptionWithPrint()
                        ? $fb->remainingPrintsFor($user)
                        : 0,
                    'can_view_key'     => $user->hasActiveSubscriptionWithKeys(),
                ]);

            $data['flipbooks'] = $flipbooks;
        }

        return Inertia::render('User/Dashboard', $data);
    }

    /**
     * Mostrar detalles de una suscripción.
     */
    public function show(Subscription $subscription)
    {
        if ($subscription->user_id !== Auth::id()) {
            abort(403);
        }
        return Inertia::render('Subscriptions/Show', compact('subscription'));
    }

    /**
     * Actualizar fecha de fin de suscripción (solo admin).
     */
    public function update(Request $request, Subscription $subscription)
    {
        $this->authorize('update', $subscription);

        $validated = $request->validate([
            'end_date' => 'required|date|after:today',
        ]);

        $subscription->update(['end_date' => Carbon::parse($validated['end_date'])]);

        return redirect()->route('admin.users.index')->with('success', 'Vigencia actualizada.');
    }

    /**
     * Cancelar suscripción.
     */
    public function destroy(Subscription $subscription)
    {
        if ($subscription->user_id !== Auth::id()) {
            abort(403);
        }
        $subscription->delete();
        return redirect()->route('subscriptions.index');
    }

    /**
     * Devuelve los flipbooks obtenidos por suscripción para un usuario específico.
     *
     * Esta consulta se basa en la tabla `activation_keys` con fuente = 'subscription' y claves no bloqueadas.
     * Permite filtrar los resultados por:
     * - `publication_id`: para limitar los flipbooks a una publicación específica.
     * - `year`: para limitar por año de creación del flipbook.
     * - `per_page`: para definir la cantidad de resultados por página (paginación).
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id  ID del usuario
     * @return \Illuminate\Http\JsonResponse  Lista paginada de flipbooks por suscripción
     */
    public function getSubscriptionFlipbooks(Request $request, $id)
    {
        // Validación y usuario
        $user = \App\Models\User::findOrFail($id);

        // Parámetros opcionales de filtro
        $publicationId = $request->input('publication_id');
        $year = $request->input('year');
        $perPage = $request->input('per_page', 10);

        // Base query: flipbooks obtenidos por suscripción
        $query = \App\Models\Flipbook::select(
            'flipbooks.id',
            'flipbooks.title',
            'flipbooks.description',
            'flipbooks.cover_image',
            'flipbooks.created_at',
            DB::raw("'subscription' as source")
        )
        ->join('activation_keys', 'flipbooks.id', '=', 'activation_keys.flipbook_id')
        ->where('activation_keys.user_id', $user->id)
        ->where('activation_keys.source', 'subscription')
        ->where('activation_keys.blocked', false);

        // Filtro por publicación (si se requiere)
        if ($publicationId) {
            $query->where('flipbooks.publication_id', $publicationId);
        }

        // Filtro por año de creación
        if ($year) {
            $query->whereYear('flipbooks.created_at', $year);
        }

        // Paginación
        $flipbooks = $query->orderBy('flipbooks.created_at', 'desc')->paginate($perPage);

        return response()->json($flipbooks);
    }

}
