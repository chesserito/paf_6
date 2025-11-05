<?php

namespace App\Http\Controllers;

use App\Models\Carrito;
use App\Models\Payment;
use App\Models\Coupon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Flipbook;

use Srmklive\PayPal\Services\PayPal as PayPalClient;
use Illuminate\Support\Facades\Log;

class CartController extends Controller
{
    // Mostrar los ítems en el carrito
    public function show(Request $request)
    {
        $user = $request->user();
    
        // Cargar el carrito con la información del ítem comprable (purchasable)
        $carrito = Carrito::where('user_id', $user->id)
                    ->with('purchasable')
                    ->get()
                    ->map(function ($item) {
                        if ($item->purchasable instanceof \App\Models\Flipbook) {
                            return [
                                'id' => $item->id,
                                'type' => 'flipbook',
                                'purchasable_id' => $item->purchasable->id,
                                'purchasable_type' => 'App\\Models\\Flipbook',
                                'title' => $item->purchasable->title,
                                'description' => $item->purchasable->description,
                                'price' => $item->purchasable->price,
                                'cover_image' => $item->purchasable->cover_image,
                                'quantity' => $item->quantity,
                            ];
                        } elseif ($item->purchasable instanceof \App\Models\SubscriptionPlan) {
                            return [
                                'id' => $item->id,
                                'type' => 'subscription',
                                'purchasable_id' => $item->purchasable->id,
                                'purchasable_type' => 'App\\Models\\SubscriptionPlan',
                                'title' => $item->purchasable->name,
                                'description' => $item->purchasable->description,
                                'price' => $item->purchasable->price,
                                'quantity' => $item->quantity,
                            ]; 
                        }
                        return $item;
                    });
    
        return Inertia::render('Cart/Show', [
            'carrito' => $carrito,
        ]);
    }
    
       
    // Finalizar la compra 
public function checkout(Request $request)
{
    $user = $request->user();
    $carrito = Carrito::where('user_id', $user->id)->with('purchasable')->get();

    if ($carrito->isEmpty()) {
        return redirect()->back()->with('error', 'El carrito está vacío.');
    }

    // Calcular subtotal
    $subtotal = round($carrito->sum(fn($item) => $item->purchasable->price * $item->quantity), 2);
    $couponCode = $request->input('coupon_code', null);
    $discountAmount = 0;

    // Aplicar cupón si existe
    if ($couponCode) {
        $coupon = Coupon::where('code', $couponCode)->first();
        if ($coupon && $coupon->isValid()) {
            if ($coupon->discount_type === 'fixed') {
                $discountAmount = $coupon->discount_amount;
            } elseif ($coupon->discount_type === 'percentage') {
                $discountAmount = ($subtotal * $coupon->discount_amount) / 100;
            }

            $discountAmount = min(round($discountAmount, 2), $subtotal);
            $coupon->incrementUsage();
            session(['code_coupon' => $couponCode]);
        } else {
            return redirect()->back()->with('error', 'El cupón no es válido o ha expirado.');
        }
    }

    // Aplicar descuento
    $totalAfterDiscount = max($subtotal - $discountAmount, 0);

    // 🔸 NUEVO: recargo del 10% sobre el monto neto
    $surchargeRate = 0.10;
    $surcharge = round($totalAfterDiscount * $surchargeRate, 2);
    $totalPrice = round($totalAfterDiscount + $surcharge, 2);

    // 🧾 LOGS DE DEPURACIÓN
    Log::info('🧾 [Checkout Breakdown]', [
        'user_id'           => $user->id,
        'subtotal'          => $subtotal,
        'discountAmount'    => $discountAmount,
        'totalAfterDiscount'=> $totalAfterDiscount,
        'surchargeRate'     => $surchargeRate,
        'surcharge'         => $surcharge,
        'totalPriceFinal'   => $totalPrice,
    ]);

    if ($totalPrice <= 0) {
        return redirect()->back()->with('error', 'El total a pagar debe ser mayor que cero.');
    }

    try {
        $paypal = new PayPalClient();
        $paypal->setApiCredentials(config('paypal'));
        $token = $paypal->getAccessToken();
        $paypal->setAccessToken($token);

        // Crear orden con recargo incluido
        $order = $paypal->createOrder([
            "intent" => "CAPTURE",
            "purchase_units" => [[
                "amount" => [
                    "currency_code" => "MXN",
                    "value" => number_format($totalPrice, 2, '.', ''),
                    "breakdown" => [
                        "item_total" => ["currency_code" => "MXN", "value" => number_format($subtotal, 2, '.', '')],
                        "discount"   => ["currency_code" => "MXN", "value" => number_format($discountAmount, 2, '.', '')],
                        "handling"   => ["currency_code" => "MXN", "value" => number_format($surcharge, 2, '.', '')], // 💰 recargo
                    ],
                ],
            ]],
            "application_context" => [
                "cancel_url" => url('/payment/cancel'),
                "return_url" => url('/payment-success'),
            ],
        ]);

        // Guardar ID de orden PayPal
        $order_id = $order['id'] ?? null;
        session(['paypal_order_id' => $order_id]);

        Log::info('💰 Orden de PayPal creada con éxito', [
            'paypal_order_id' => $order_id,
            'order_payload'   => $order,
        ]);

        // Redirigir al usuario a PayPal
        foreach ($order['links'] as $link) {
            if ($link['rel'] === 'approve') {
                return redirect($link['href']);
            }
        }

        Log::error('No se pudo obtener la URL de aprobación de PayPal.', ['order' => $order]);
        return redirect()->back()->with('error', 'No se pudo obtener la URL de aprobación de PayPal.');

    } catch (\Exception $e) {
        Log::error('❌ Error al procesar el pago de PayPal', [
            'message' => $e->getMessage(),
            'user_id' => $user->id,
            'total'   => $totalPrice,
        ]);
        return redirect()->back()->with('error', 'Error al iniciar el proceso de pago.');
    }
}

    

    // Eliminar un ítem del carrito
    public function destroy($id)
    {
        $carritoItem = Carrito::findOrFail($id);
        $carritoItem->delete();
        return redirect()->route('cart.show')->with('success', 'Item eliminado del carrito.');
    }

}
