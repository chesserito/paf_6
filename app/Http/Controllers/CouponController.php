<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Coupon;
use App\Models\Flipbook;
use App\Models\SubscriptionPlan;
use App\Models\Publication;
use Inertia\Inertia;
use Illuminate\Http\JsonResponse;

class CouponController extends Controller
{
    // 📋 Mostrar todos los cupones de la publicación activa
    public function index(Request $request)
    {
        $publications = Publication::all(['id', 'name']);
        $pubId = (int) $request->input(
            'publication_id',
            app('active_publication')->id
        );

        $coupons = Coupon::with(['publication', 'flipbooks', 'subscriptionPlans'])
            ->where('publication_id', $pubId)
            ->get();

        return Inertia::render('Admin/Coupons/Index', [
            'publications'          => $publications,
            'initialCoupons'        => $coupons,
            'selectedPublicationId' => $pubId,
        ]);
    }

    // 🆕 Formulario de creación
    public function create()
    {
        $publications = Publication::all(['id', 'name']);

        return Inertia::render('Admin/Coupons/Create', [
            'publications' => $publications,
        ]);
    }

    // 🔗 Cargar recursos de una publicación (flipbooks y planes)
    public function resourcesForPublication(int $publicationId): JsonResponse
    {
        $flipbooks = Flipbook::where('publication_id', $publicationId)
            ->select('id', 'title')
            ->get();

        $subscriptionPlans = SubscriptionPlan::where('publication_id', $publicationId)
            ->select('id', 'name')
            ->get();

        return response()->json([
            'flipbooks'         => $flipbooks,
            'subscriptionPlans' => $subscriptionPlans,
        ]);
    }

    // 💾 Guardar nuevo cupón
    public function store(Request $request)
    {
        $validated = $request->validate([
            'publication_id'          => 'required|exists:publications,id',
            'code'                    => 'required|string|unique:coupons,code',
            'discount_type'           => 'required|in:fixed,percentage',
            'discount_amount'         => 'required|numeric|min:0',
            'expires_at'              => 'nullable|date',
            'usage_limit'             => 'nullable|integer|min:1',
            'active'                  => 'required|boolean',
            'salesman'                => 'nullable|string|max:255',
            'flipbook_ids'            => 'array',
            'flipbook_ids.*'          => 'exists:flipbooks,id',
            'subscription_plan_ids'   => 'array',
            'subscription_plan_ids.*' => 'exists:subscription_plans,id',
            'featured'                => 'boolean',
            'show_globally'           => 'boolean',
            'banner_title'            => 'nullable|string|max:255',
            'banner_message'          => 'nullable|string|max:1000',
        ]);

        // 🔒 Normalizar booleanos
        $validated['featured'] = $request->boolean('featured');
        $validated['show_globally'] = $request->boolean('show_globally');

        $publicationId = (int) $validated['publication_id'];

        // ✅ Exclusividad: sólo un cupón global o destacado local
        if ($validated['show_globally']) {
            Coupon::where('show_globally', true)->update(['show_globally' => false]);
        }
        if ($validated['featured']) {
            Coupon::where('publication_id', $publicationId)->update(['featured' => false]);
        }

        // Crear cupón
        $coupon = Coupon::create($validated);

        // Asociar flipbooks válidos
        if (!empty($validated['flipbook_ids'])) {
            $validFlipbookIds = Flipbook::where('publication_id', $publicationId)
                ->whereIn('id', $validated['flipbook_ids'])
                ->pluck('id')
                ->toArray();
            $coupon->flipbooks()->attach($validFlipbookIds);
        }

        // Asociar planes válidos
        if (!empty($validated['subscription_plan_ids'])) {
            $validPlanIds = SubscriptionPlan::where('publication_id', $publicationId)
                ->whereIn('id', $validated['subscription_plan_ids'])
                ->pluck('id')
                ->toArray();
            $coupon->subscriptionPlans()->attach($validPlanIds);
        }

        return redirect()
            ->route('admin.coupons.index')
            ->with('success', 'Cupón creado exitosamente.');
    }

    // ✏️ Editar cupón
    public function edit(Coupon $coupon)
    {
        $publicationId = app('active_publication')->id;
        if ($coupon->publication_id !== $publicationId) {
            abort(403, 'No autorizado');
        }

        $flipbooks = Flipbook::forCurrentPublication()->select('id', 'title')->get();
        $subscriptionPlans = SubscriptionPlan::forCurrentPublication()->select('id', 'name')->get();

        $couponFlipbookIds = $coupon->flipbooks()->pluck('flipbooks.id')->toArray();
        $couponSubscriptionIds = $coupon->subscriptionPlans()->pluck('subscription_plans.id')->toArray();

        return Inertia::render('Admin/Coupons/Edit', [
            'coupon'                 => $coupon,
            'flipbooks'              => $flipbooks,
            'subscriptionPlans'      => $subscriptionPlans,
            'couponFlipbookIds'      => $couponFlipbookIds,
            'couponSubscriptionIds'  => $couponSubscriptionIds,
        ]);
    }

    // 🔄 Actualizar cupón
    public function update(Request $request, Coupon $coupon)
    {
        $publicationId = app('active_publication')->id;
        if ($coupon->publication_id !== $publicationId) {
            abort(403, 'No autorizado');
        }

        $validated = $request->validate([
            'code'                    => 'required|string|unique:coupons,code,' . $coupon->id,
            'discount_type'           => 'required|in:fixed,percentage',
            'discount_amount'         => 'required|numeric|min:0',
            'expires_at'              => 'nullable|date',
            'usage_limit'             => 'nullable|integer|min:1',
            'active'                  => 'required|boolean',
            'salesman'                => 'nullable|string|max:255',
            'flipbook_ids'            => 'array',
            'flipbook_ids.*'          => 'exists:flipbooks,id',
            'subscription_plan_ids'   => 'array',
            'subscription_plan_ids.*' => 'exists:subscription_plans,id',
            'featured'                => 'boolean',
            'show_globally'           => 'boolean',
            'banner_title'            => 'nullable|string|max:255',
            'banner_message'          => 'nullable|string|max:1000',
        ]);

        // 🔒 Normalizar booleanos
        $validated['featured'] = $request->boolean('featured');
        $validated['show_globally'] = $request->boolean('show_globally');

        // ✅ Exclusividad: sólo un cupón global o destacado local
        if ($validated['show_globally']) {
            Coupon::where('show_globally', true)
                ->where('id', '!=', $coupon->id)
                ->update(['show_globally' => false]);
        }
        if ($validated['featured']) {
            Coupon::where('publication_id', $publicationId)
                ->where('id', '!=', $coupon->id)
                ->update(['featured' => false]);
        }

        $coupon->update($validated);

        // Sincronizar flipbooks válidos
        $flipbookIds = [];
        if (!empty($validated['flipbook_ids'])) {
            $flipbookIds = Flipbook::whereIn('id', $validated['flipbook_ids'])
                ->where('publication_id', $publicationId)
                ->pluck('id')
                ->toArray();
        }
        $coupon->flipbooks()->sync($flipbookIds);

        // Sincronizar planes válidos
        $planIds = [];
        if (!empty($validated['subscription_plan_ids'])) {
            $planIds = SubscriptionPlan::whereIn('id', $validated['subscription_plan_ids'])
                ->where('publication_id', $publicationId)
                ->pluck('id')
                ->toArray();
        }
        $coupon->subscriptionPlans()->sync($planIds);

        return redirect()
            ->route('admin.coupons.index')
            ->with('success', 'Cupón actualizado exitosamente.');
    }

    // ❌ Eliminar cupón
    public function destroy(Coupon $coupon)
    {
        $publicationId = app('active_publication')->id;
        if ($coupon->publication_id !== $publicationId) {
            abort(403, 'No autorizado');
        }

        $coupon->delete();

        return redirect()
            ->route('admin.coupons.index')
            ->with('success', 'Cupón eliminado exitosamente.');
    }

    // ✅ Validar cupón en checkout
    public function validateCoupon(Request $request)
    {
        $publicationId = app('active_publication')->id;

        $validated = $request->validate([
            'code'                  => 'required|string',
            'total_amount'          => 'required|numeric',
            'items'                 => 'required|array',
            'items.*.purchasable_id'   => 'required|integer',
            'items.*.purchasable_type' => 'required|string',
            'items.*.price'            => 'required|numeric',
        ]);

        $code  = $validated['code'];
        $items = $validated['items'];

        $coupon = Coupon::where('code', $code)
            ->where(function ($q) use ($publicationId) {
                $q->where('publication_id', $publicationId)
                  ->orWhere('show_globally', true);
            })
            ->first();

        if (!$coupon || !$coupon->isValid()) {
            return response()->json(['message' => 'El cupón no es válido.'], 400);
        }

        $allowedFlipbookIds = $coupon->flipbooks()->pluck('flipbooks.id')->toArray();
        $allowedSubscriptionIds = $coupon->subscriptionPlans()->pluck('subscription_plans.id')->toArray();

        $discountAmount = 0;
        $totalWithDiscount = 0;
        $discountedItems = [];

        foreach ($items as $item) {
            $isValid = false;

            if (
                $item['purchasable_type'] === 'App\\Models\\Flipbook' &&
                in_array($item['purchasable_id'], $allowedFlipbookIds)
            ) {
                $isValid = true;
            }

            if (
                $item['purchasable_type'] === 'App\\Models\\SubscriptionPlan' &&
                in_array($item['purchasable_id'], $allowedSubscriptionIds)
            ) {
                $isValid = true;
            }

            if ($isValid) {
                if ($coupon->discount_type === 'fixed') {
                    $discount = min($coupon->discount_amount, $item['price']);
                } else {
                    $discount = ($item['price'] * $coupon->discount_amount) / 100;
                }

                $discount = round($discount, 2);
                $discountAmount += $discount;
                $totalWithDiscount += ($item['price'] - $discount);

                $discountedItems[] = [
                    'purchasable_id' => $item['purchasable_id'],
                    'discount'       => $discount,
                ];
            } else {
                $totalWithDiscount += $item['price'];
            }
        }

        return response()->json([
            'discount_amount'   => round($discountAmount, 2),
            'new_total'         => round($totalWithDiscount, 2),
            'discounted_items'  => $discountedItems,
        ]);
    }
}
