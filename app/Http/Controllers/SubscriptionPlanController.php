<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SubscriptionPlan;
use App\Models\Purchasable;
use Inertia\Inertia;
use App\Models\Carrito;
use App\Models\Publication;
use Illuminate\Support\Facades\Storage;

class SubscriptionPlanController extends Controller
{
    // ----------------- ADMIN -----------------
 
    public function index()
    {
        $plans = SubscriptionPlan::with('publication')->get();
        $publications = Publication::all();
        return Inertia::render('Admin/Subscriptions/Index', compact('plans', 'publications'));
    }

    public function create()
    {
        $publications = Publication::all();
        $tiers = ['basic' => 'Básica', 'plus' => 'Plus'];
        return Inertia::render('Admin/Subscriptions/Create', compact('publications', 'tiers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'                     => 'required|string|max:255',
            'duration'                 => 'required|integer|min:1',
            'price'                    => 'required|numeric|min:0',
            'publication_id'           => 'sometimes|nullable|exists:publications,id',
            'description'              => 'nullable|string',
            'tier'                     => 'required|in:basic,plus',
            'includes_print'           => 'required|boolean',
            'includes_activation_keys' => 'required|boolean',
        ]);
        $data['publication_id'] = $data['publication_id'] ?? app('active_publication')->id;

        $plan = SubscriptionPlan::create($data);

        Purchasable::create([
            'purchasable_id'   => $plan->id,
            'purchasable_type' => SubscriptionPlan::class,
            'price'            => $plan->price,
        ]);

        return redirect()->route('admin.subscriptions.index')
                         ->with('success', 'Plan creado exitosamente');
    }

    public function edit(SubscriptionPlan $subscriptionPlan)
    {
        $publications = Publication::all();
        $tiers = ['basic' => 'Básica', 'plus' => 'Plus'];
        return Inertia::render('Admin/Subscriptions/Edit', [
            'plan'          => $subscriptionPlan,
            'publications'  => $publications,
            'tiers'         => $tiers,
        ]);
    }

    public function update(Request $request, SubscriptionPlan $subscriptionPlan)
    {
        $validatedData = $request->validate([
            'name'                     => 'required|string|max:255',
            'duration'                 => 'required|integer|min:1',
            'price'                    => 'required|numeric|min:0',
            'description'              => 'nullable|string',
            'publication_id'           => 'required|exists:publications,id',
            'tier'                     => 'required|in:basic,plus',
            'includes_print'           => 'required|boolean',
            'includes_activation_keys' => 'required|boolean',
        ]);

        $subscriptionPlan->update($validatedData);

        Purchasable::updateOrCreate(
            [
                'purchasable_id'   => $subscriptionPlan->id,
                'purchasable_type' => SubscriptionPlan::class,
            ],
            ['price' => $validatedData['price']]
        );

        return redirect()->route('admin.subscriptions.index')
                         ->with('success', 'Plan actualizado exitosamente');
    }

    public function destroy(SubscriptionPlan $subscriptionPlan)
    {
        try {
            $purchasable = Purchasable::where('purchasable_id', $subscriptionPlan->id)
                ->where('purchasable_type', SubscriptionPlan::class)
                ->first();

            if ($purchasable) {
                $purchasable->delete();
            }

            $subscriptionPlan->delete();

            return redirect()->route('admin.subscriptions.index')
                             ->with('success', 'Plan eliminado exitosamente');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Hubo un error al eliminar el plan.']);
        }
    }

    // ----------------- TIENDA (Usuario) -----------------

    public function planIndex(Request $request)
    {
        $subscriptions = SubscriptionPlan::forCurrentPublication()->get();

        $user = $request->user();
        $cartItemCount = $user ? Carrito::where('user_id', $user->id)->sum('quantity') : 0;

        return Inertia::render('User/Suscripciones', [
            'subscriptions'  => $subscriptions->map(fn($sub) => [
                'id'                      => $sub->id,
                'name'                    => $sub->name,
                'tier'                    => $sub->tier,
                'price'                   => $sub->price,
                'description'             => $sub->description,
                'includesPrint'           => $sub->allowsPrint(),
                'includesActivationKeys'  => $sub->allowsActivationKeys(),
            ]),
            'cartItemCount'  => $cartItemCount,
        ]);
    } 

    public function show($id)
    {
        $suscripcion = SubscriptionPlan::forCurrentPublication()->findOrFail($id);

        return Inertia::render('User/ShowS', [
            'suscripcion' => [
                'id'                      => $suscripcion->id,
                'name'                    => $suscripcion->name,
                'tier'                    => $suscripcion->tier,
                'price'                   => $suscripcion->price,
                'description'             => $suscripcion->description,
                'includesPrint'           => $suscripcion->allowsPrint(),
                'includesActivationKeys'  => $suscripcion->allowsActivationKeys(),
            ],
            'csrf_token' => csrf_token(),
        ]);
    }

    public function indexPublications()
    {
        // 1) Obtén las publicaciones activas
        $publications = Publication::where('active', true)->get()
            ->map(fn($pub) => [
                'id'           => $pub->id,
                'name'         => $pub->name,
                'logo'         => $pub->logo_path ? Storage::url($pub->logo_path) : null,
                // no necesitas latest_plan aquí si sólo muestras la lista de publicaciones
            ]);

        // 2) Cuenta total de ítems en el carrito del usuario logueado
        $cartItemCount = Carrito::where('user_id', auth()->id())->sum('quantity');

        // 3) Renderiza y pasa todas las props que tu Vue espera:
        return Inertia::render('User/Suscripciones', [
            'publications'   => $publications,
            'publication'    => null,     // ninguna publicada aún
            'plans'          => [],       // array vacío de planes
            'cartItemCount'  => $cartItemCount,
        ]);
    }

    // Mostrar planes de una publicación concreta
    public function showPublicationPlans($publicationId)
    {
        // 1) Todas las publicaciones para volver atrás
        $publications = Publication::where('active', true)->get()
            ->map(fn($pub) => [
                'id'   => $pub->id,
                'name' => $pub->name,
                'logo' => $pub->logo_path ? Storage::url($pub->logo_path) : null,
            ]);

        // 2) Publicación seleccionada
        $pub = Publication::findOrFail($publicationId);
        $publication = [
            'id'   => $pub->id,
            'name' => $pub->name,
            'logo' => $pub->logo_path ? Storage::url($pub->logo_path) : null,
        ];

        // 3) Planes de esa publicación
        $plans = SubscriptionPlan::where('publication_id', $publicationId)->get()
            ->map(fn($sub) => [
                'id'                     => $sub->id,
                'name'                   => $sub->name,
                'tier'                   => $sub->tier,
                'price'                  => $sub->price,
                'description'            => $sub->description,
                'includesPrint'          => $sub->allowsPrint(),
                'includesActivationKeys' => $sub->allowsActivationKeys(),
            ]);

        // 4) Contador del carrito
        $cartItemCount = Carrito::where('user_id', auth()->id())->sum('quantity');

        return Inertia::render('User/Suscripciones', [
            'publications'  => $publications,
            'publication'   => $publication,
            'plans'         => $plans,
            'cartItemCount' => $cartItemCount,
        ]);
    }


    public function addToCart(Request $request, $planId)
    {
        $user = $request->user();
        $plan = SubscriptionPlan::findOrFail($planId);
        $publicationId = $plan->publication_id ?? publication()?->id;

        if (! $publicationId) {
            return $request->wantsJson()
                ? response()->json(['error' => 'No se pudo determinar la publicación'], 409)
                : back()->withErrors(['error' => 'No se pudo determinar la publicación']);
        }

        Carrito::updateOrCreate(
            [
                'user_id'          => $user->id,
                'purchasable_id'   => $plan->id,
                'purchasable_type' => SubscriptionPlan::class,
                'publication_id'   => $publicationId,
            ],
            ['quantity' => 1]
        );

        // 🔸 nuevo → calcular el total en el carrito
        $cartCount = Carrito::where('user_id', $user->id)->sum('quantity');

        // Si la petición espera JSON (Axios), lo devolvemos
        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'message'        => 'Plan agregado al carrito',
                'cartItemCount'  => $cartCount,
            ]);
        }

        // Peticiones normales → redirigir
        return back()->with([
            'success'        => 'Plan agregado al carrito',
            'cartItemCount'  => $cartCount,
        ]);
    }







}
