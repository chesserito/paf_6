<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;


class OrderController extends Controller
{
    // Método para obtener los datos de la base de datos
// OrderController.php
public function index()
{
    $user = auth()->user();
  //  Log::info('Usuario autenticado:', ['user_id' => $user->id]);

    $orders = Order::where('user_id', $user->id)
        ->with(['flipbooks', 'subscriptionPlans'])
        ->get();

  //  Log::info('Órdenes recuperadas para el usuario:', ['orders' => $orders]);

    $mappedOrders = $orders->map(function ($order) {
        $items = collect();

        // Mapeo de flipbooks
        $order->flipbooks->each(function ($flipbook) use ($items) {
            $items->push([
                'product_name' => $flipbook->title ?? 'Flipbook no disponible',
                'quantity' => $flipbook->pivot->quantity ?? 1,
            ]);
        });

        // Mapeo de subscription plans
        $order->subscriptionPlans->each(function ($subscriptionPlan) use ($items) {
            $items->push([
                'product_name' => $subscriptionPlan->name ?? 'Suscripción no disponible',
                'quantity' => 1,
            ]);
        });

        return [
            'id' => $order->id,
            'paypal_order_id' => $order->paypal_order_id ?? 'ID de PayPal no disponible',
            'date' => $order->created_at ? $order->created_at->format('d/m/Y') : 'Fecha no disponible',
            'items' => $items,
            'total' => $order->total_paid ?? 'Total no disponible',
        ];
    });

   // Log::info('Órdenes mapeadas para el frontend:', ['mappedOrders' => $mappedOrders]);

    return Inertia::render('User/Pedidos', [
        'orders' => $mappedOrders,
    ]);
}

}
