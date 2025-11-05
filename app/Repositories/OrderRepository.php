<?php

namespace App\Repositories;

use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class OrderRepository
{
    public function getOrders()
    {
        $user = Auth::user();
        
        try {
            // Obtener los pedidos del usuario con los items comprados
            $orders = Order::where('user_id', $user->id)
                        ->with(['flipbooks', 'subscriptions']) // Cargar flipbooks y suscripciones
                        ->get()
                        ->map(function ($order) {
                            Log::info('Detalles de la orden:', [
                                'order_id' => $order->id,
                                'paypal_order_id' => $order->paypal_order_id,
                                'created_at' => $order->created_at,
                                'total_paid' => $order->total_paid,
                            ]);

                            return [
                                'id' => $order->id,
                                'paypal_order_id' => $order->paypal_order_id ?? 'PayPal ID no disponible', // Incluye el PayPal ID
                                'date' => $order->created_at ? $order->created_at->format('d/m/Y') : 'Fecha no disponible', // Usar el campo created_at para la fecha
                                'items' => $order->flipbooks->map(function ($flipbook) {
                                    return [
                                        'product_name' => $flipbook->title ?? 'Flipbook no disponible',
                                        'quantity' => $flipbook->pivot->quantity ?? 1,
                                    ];
                                })->merge($order->subscriptions->map(function ($subscription) {
                                    return [
                                        'product_name' => $subscription->subscriptionPlan->name ?? 'Suscripción no disponible',
                                        'quantity' => 1, // Las suscripciones suelen ser de una sola unidad
                                    ];
                                })),
                                'total' => $order->total_paid ?? 'Total no disponible',
                            ];
                        });

            return $orders;

        } catch (\Exception $e) {
            Log::error('Error al obtener las órdenes:', [
                'error_message' => $e->getMessage(),
                'error_trace' => $e->getTraceAsString(),
            ]);
            return collect([]); // Devuelve una colección vacía en caso de error
        }
    }
}

