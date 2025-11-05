<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class UserController extends Controller
{
    // Mostrar planes de suscripción (solo de la publicación activa)
    public function showSubscriptionPlans()
    {
        $plans = SubscriptionPlan::forCurrentPublication()->get();

        return Inertia::render('Admin/Subscriptions/Suscripciones', [
            'plans' => $plans,
        ]);
    }
    
    public function getAuthenticatedUser()
    {
        try {
            $user = Auth::user();
            return response()->json(['user' => $user]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Usuario no autenticado.'], 401);
        }
    }

    public function getLastPurchase()
    {
        try {
            $user = Auth::user();
            $lastOrder = $user->orders()->with('items.purchasable')->latest()->first(); 
            if ($lastOrder) {
                $item = $lastOrder->items->first()->purchasable;
                return response()->json(['item' => $item]);
            }
            return response()->json(['item' => null], 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al obtener la última compra.'], 500);
        }
    }

    // Asigna una suscripción a un usuario (solo si el plan pertenece a la publicación activa)
    protected function assignSubscriptionToUser(User $user, $subscription_plan_id)
    {
        try {
            $plan = SubscriptionPlan::forCurrentPublication()->findOrFail($subscription_plan_id);

            $subscription = new Subscription([
                'user_id' => $user->id,
                'subscription_plan_id' => $plan->id,
                'start_date' => now(),
                'end_date' => now()->addMonths($plan->duration),
                'total_cost' => $plan->price,
                'status' => 'active',
            ]);
            $subscription->save();
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function showPasswordUpdateForm()
    {
        return inertia('User/UpdatePassword');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'password' => 'required|confirmed|min:8',
        ]);

        $user = Auth::user();
        $user->password = bcrypt($request->password);
        $user->phone = $request->phone ?? $user->phone;
        $user->password_changed = true;
        $user->save();

        return redirect()->route('dashboard');
    }
}
