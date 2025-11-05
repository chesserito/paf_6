<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Srmklive\PayPal\Services\PayPal as PayPalClient;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;

use App\Models\Carrito;
use App\Models\Order;
use App\Models\Coupon;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Flipbook;
use App\Models\ActivationKey;
use App\Models\PrintPermission;

use App\Http\Controllers\ActivationController;

use App\Mail\PaymentSuccessMail;
use App\Mail\SubscriptionPurchaseMail;
use App\Mail\FlipbookPurchaseMail;

class PaymentController extends Controller
{
    /**
     * Crea la orden en PayPal con items del carrito.
     */
    public function processPayment(Request $request)
    {
        if (! Auth::check()) {
            return redirect('/login')->with('error', 'Por favor, inicia sesión.');
        }

        $user = Auth::user();
        $cartItems = Carrito::where('user_id', $user->id)
            ->with('purchasable')
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()->back()->with('error', 'Carrito vacío.');
        }

        // Cupón (opcional). Ajusta tu lógica si es % o $ fijo
        $codeCoupon = session('code_coupon');
        $coupon     = $codeCoupon ? Coupon::where('code', $codeCoupon)->first() : null;
        $discount   = 0.0;
        if ($coupon) {
            // Ejemplo: si guardas monto fijo
            $discount = (float)($coupon->discount_amount ?? 0);
        }

        // Construir items + breakdown
        [$paypalItems, $amountPayload] = $this->buildPaypalItemsAndAmount($cartItems, $discount);
        $fmt = fn ($n) => number_format((float)$n, 2, '.', '');

        try {
            $paypal = new PayPalClient();
            $paypal->setApiCredentials(config('paypal'));
            $paypal->setAccessToken($paypal->getAccessToken());

            $orderPayload = [
                "intent" => "CAPTURE",
                "purchase_units" => [[
                    "reference_id" => "PU-" . now()->format('YmdHis') . "-U{$user->id}",
                    "invoice_id"   => "INV-" . now()->format('YmdHis') . "-U{$user->id}",
                    "custom_id"    => "USER-{$user->id}",

                    // 👇 Asegúrate que $amountPayload ya trae value + breakdown que cuadran
                    "amount"       => $amountPayload,

                    // 👇 Aquí tus renglones de carrito
                    "items"        => $paypalItems,
                ]],

                // ✅ Recomendado por los docs actuales:
                "payment_source" => [
                    "paypal" => [
                        "experience_context" => [
                            "brand_name"          => "Revista PAF",
                            "shipping_preference" => "NO_SHIPPING",
                            "user_action"         => "PAY_NOW",
                            "return_url"          => url('/payment-success'),
                            "cancel_url"          => url('/payment/cancel'),
                        ]
                    ]
                ],
            ];

            $order = $paypal->createOrder($orderPayload);
            session(['paypal_order_id' => $order['id'] ?? null]);

            foreach ($order['links'] as $link) {
                if ($link['rel'] === 'approve') {
                    return redirect($link['href']);
                }
            }

            Log::error('No se obtuvo URL de aprobación de PayPal.', ['payload' => $orderPayload, 'response' => $order ?? []]);
            return redirect()->back()->with('error', 'No se obtuvo URL de PayPal.');
        } catch (\Throwable $e) {
            Log::error('Error PayPal createOrder: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return redirect()->back()->with('error', 'Error al iniciar pago.');
        }
    }

 /**
 * Callback de éxito: captura en PayPal, registra orden, procesa items y envía correos.
 */
public function paymentSuccess(Request $request)
{
    if (! $request->has('token')) {
        return redirect('/tienda')->with('error', 'Token no encontrado.');
    }

    $token = $request->input('token');

    try {
        $paypal = new PayPalClient();
        $paypal->setApiCredentials(config('paypal'));
        $paypal->setAccessToken($paypal->getAccessToken());

        $response = $paypal->capturePaymentOrder($token);

        // Validación de estado PayPal (orden y capture)
        $status        = $response['status'] ?? null;
        $captureStatus = $response['purchase_units'][0]['payments']['captures'][0]['status'] ?? null;

        if ($status !== 'COMPLETED' || $captureStatus !== 'COMPLETED') {
            Log::error('Pago no completado', ['status' => $status, 'capture_status' => $captureStatus, 'resp' => $response]);
            return redirect('/tienda')->with('error', 'Error al procesar el pago.');
        }

        // Mismatch con la orden de sesión (opcional pero recomendado)
        if (session('paypal_order_id') && session('paypal_order_id') !== ($response['id'] ?? null)) {
            Log::warning('paypal_order_id mismatch', [
                'session' => session('paypal_order_id'),
                'paypal'  => $response['id'] ?? null
            ]);
        }

        // Idempotencia por paypal_order_id
        $existingOrder = Order::where('paypal_order_id', $response['id'])->first();
        if ($existingOrder) {
            // Ya procesado previamente
            $existingOrder->load(['purchasableItems', 'subscriptionPlans']);

            return Inertia::render('Payment/PaymentSuccess', [
                'order' => [
                    'order_id'   => $existingOrder->id,
                    'total_paid' => $existingOrder->total_paid,
                    'items'      => $existingOrder
                        ->purchasableItems
                        ->merge($existingOrder->subscriptionPlans)
                        ->map(fn($item) => [
                            'name'     => $item instanceof Flipbook ? $item->title : $item->name,
                            'price'    => $item->price ?? 0,
                            'quantity' => $item->pivot->quantity ?? 1,
                        ]),
                ]
            ]);
        }

        // Proceso normal (primera vez)
        DB::beginTransaction();

        $order  = $this->registerOrder($response);      // Solo crea la Orden
        $notice = $this->processPurchasedItems($order);  // Claves/propiedad/permisos; SIEMPRE retorna arreglo

        // Vaciar carrito
        Carrito::where('user_id', Auth::id())->delete();

        DB::commit();

        // Limpiar sesión de cupón y orden PayPal
        session()->forget('code_coupon');
        session()->forget('paypal_order_id');

        // Carga relaciones para correo y vista
        $order->load(['purchasableItems', 'subscriptionPlans']);

        // ---- Correos post-commit ----
        try {
            $user      = Auth::user();
            $emailData = $this->composeOrderEmailData($order); // items + totals

            // 1) ADMIN/SOPORTE: 1 correo
            Mail::to('soporte@casiacreaciones.com.mx')
                ->bcc('pilloavila@gmail.com')
                ->send(new \App\Mail\PaymentSuccessMail(
                    order : $order,
                    user  : $user,
                    items : $emailData['items'],
                    totals: $emailData['totals']
                ));

            // 2) CLIENTE: 1 correo consolidado (recibo + claves + descargas + suscripción)
            Mail::to($user->email)
                ->send(new \App\Mail\PurchaseConsolidatedMail(
                    order : $order,
                    user  : $user,
                    items : $emailData['items'],
                    totals: $emailData['totals'],
                    subscriptionDetails    : $notice['subscriptionDetails']    ?? null,
                    subscriptionActivation : $notice['subscriptionActivation'] ?? null,
                    magazineActivations    : $notice['magazineActivations']    ?? []
                ));

            // Importante: NO enviar aquí SubscriptionPurchaseMail o FlipbookPurchaseMail al cliente,
            // ya que esa información va incluida en el correo consolidado.
        } catch (\Throwable $mailEx) {
            Log::warning('Pago OK pero falló envío de correo(s): '.$mailEx->getMessage());
        }

        // ---- Vista de éxito ----
        return Inertia::render('Payment/PaymentSuccess', [
            'order' => [
                'order_id'   => $order->id,
                'total_paid' => $order->total_paid,
                'items'      => $order
                    ->purchasableItems
                    ->merge($order->subscriptionPlans)
                    ->map(fn($item) => [
                        'name'     => $item instanceof Flipbook ? $item->title : $item->name,
                        'price'    => $item->price ?? 0,
                        'quantity' => $item->pivot->quantity ?? 1,
                    ]),
            ]
        ]);

    } catch (\Throwable $e) {
        Log::error('Error en paymentSuccess: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);
        try { DB::rollBack(); } catch (\Throwable $ignored) {}
        return redirect('/tienda')->with('error', 'Error al procesar el pago.');
    }
}


    /**
     * Crea la orden en tu BD (sin correos).
     */
    protected function registerOrder(array $response): Order
    {
        $user         = Auth::user();
        $codeCoupon   = session('code_coupon');
        $captured     = (float)($response['purchase_units'][0]['payments']['captures'][0]['amount']['value'] ?? 0.0);
        $paypalStatus = $response['status'] ?? 'COMPLETED';

        $order = Order::create([
            'user_id'         => $user->id,
            'paypal_order_id' => $response['id'],
            'total_paid'      => $captured,
            'status'          => $paypalStatus,
            'code_coupon'     => $codeCoupon,
        ]);

        return $order;
    }

    /**
     * Procesa los items comprados: propiedad, claves, permisos impresión, etc.
     * Debe retornar SIEMPRE el arreglo con datos para correos al usuario.
     */
    protected function processPurchasedItems(Order $order): array
    {
        $PRINTS_PURCHASE = config('paf.prints.purchase', 1); // compra: 1 impresión
        $PRINTS_PLUS     = config('paf.prints.plus', 5);     // suscripción PLUS: 5

        $user = Auth::user();
        $cart = Carrito::where('user_id', $user->id)
            ->with('purchasable')
            ->get();

        if ($cart->isEmpty()) {
            return [
                'subscriptionDetails'    => null,
                'subscriptionActivation' => null,
                'magazineActivations'    => [],
            ];
        }

        $subscriptionDetails    = null;
        $subscriptionActivation = null;
        $magazineActivations    = [];

        foreach ($cart as $item) {
            $p = $item->purchasable;

            DB::table('order_purchasable_item')->insert([
                'order_id'         => $order->id,
                'purchasable_id'   => $p->id,
                'purchasable_type' => get_class($p),
                'quantity'         => $item->quantity,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

            // 1) Suscripción
            if ($p instanceof SubscriptionPlan) {
                $sub = $this->createOrUpdateSubscription($user, $p);
                $subscriptionDetails = [
                    'plan_name'  => $p->name,
                    'start_date' => $sub->start_date,
                    'end_date'   => $sub->end_date,
                ];

                // Última revista productiva de la publicación del plan
                $latest = Flipbook::whereNotNull('file_path')
                    ->where('publication_id', $p->publication_id)
                    ->latest('created_at')
                    ->first();

                if ($latest) {
                    // Visualización siempre
                    if (! $user->ownedFlipbooks()->where('flipbook_id', $latest->id)->exists()) {
                        $user->ownedFlipbooks()->syncWithoutDetaching([
                            $latest->id => ['source' => 'subscription'],
                        ]);
                    }

                    // PLUS: clave + impresión(5)
                    if (method_exists($p, 'allowsActivationKeys') && $p->allowsActivationKeys()) {
                        $existingKey = ActivationKey::where('user_id', $user->id)
                            ->where('flipbook_id', $latest->id)
                            ->first();

                        if (! $existingKey) {
                            $keyValue = app(ActivationController::class)->generateWpStyleActivationKey(
                                $latest->title,
                                $user->name,
                                '',
                                $user->email,
                                'SubscriptionPurchase'
                            );

                            $existingKey = ActivationKey::create([
                                'user_id'     => $user->id,
                                'flipbook_id' => $latest->id,
                                'key'         => $keyValue,
                                'source'      => 'subscription',
                                'blocked'     => false,
                                'numact'      => 5,
                            ]);
                        }

                        // 👉 SIEMPRE llenar los datos para el correo, exista o no la clave previamente
                        $subscriptionActivation = [
                            'flipbook_title'    => $latest->title,
                            'activation_key'    => $existingKey->key,
                            'flipbook_pc_path'  => $latest->exe_pc_path  ? asset('storage/'.$latest->exe_pc_path)  : null,
                            'flipbook_usb_path' => $latest->exe_usb_path ? asset('storage/'.$latest->exe_usb_path) : null,
                        ];

                        // Permiso de impresión (PLUS = 5)
                        $perm = PrintPermission::firstOrCreate(
                            ['user_id' => $user->id, 'flipbook_id' => $latest->id],
                            ['prints_allowed' => $PRINTS_PLUS, 'prints_used' => 0]
                        );
                        if ($perm->prints_allowed < $PRINTS_PLUS) {
                            $perm->update(['prints_allowed' => $PRINTS_PLUS]);
                        }
                    }





                }
            }

            // 2) Flipbook individual
            elseif ($p instanceof Flipbook) {
                // Visualización del flipbook comprado
                if (! $user->ownedFlipbooks()->where('flipbook_id', $p->id)->exists()) {
                    $user->ownedFlipbooks()->syncWithoutDetaching([
                        $p->id => ['source' => 'purchase'],
                    ]);
                }

                // Clave de activación (si no existía)
                $existingKey = ActivationKey::where('user_id', $user->id)
                    ->where('flipbook_id', $p->id)
                    ->first();

                if (! $existingKey) {
                    $keyValue = app(ActivationController::class)->generateWpStyleActivationKey(
                        $p->title,
                        $user->name,
                        '',
                        $user->email,
                        'FlipbookPurchase'
                    );

                    $existingKey = ActivationKey::create([
                        'user_id'     => $user->id,
                        'flipbook_id' => $p->id,
                        'key'         => $keyValue,
                        'source'      => 'purchase',
                        'blocked'     => false,
                        'numact'      => 5,
                    ]);
                }

                // 👉 SIEMPRE incluir en el correo
                $magazineActivations[] = [
                    'flipbook_title'    => $p->title,
                    'activation_key'    => $existingKey->key,
                    'flipbook_pc_path'  => $p->exe_pc_path  ? asset('storage/'.$p->exe_pc_path)  : null,
                    'flipbook_usb_path' => $p->exe_usb_path ? asset('storage/'.$p->exe_usb_path) : null,
                ];

                // Permiso de impresión por compra (1)
                $perm = PrintPermission::firstOrCreate(
                    ['user_id' => $user->id, 'flipbook_id' => $p->id],
                    ['prints_allowed' => $PRINTS_PURCHASE, 'prints_used' => 0]
                );
                if ($perm->prints_allowed < $PRINTS_PURCHASE) {
                    $perm->update(['prints_allowed' => $PRINTS_PURCHASE]);
                }



                // Permiso de impresión por compra (1)
                $perm = PrintPermission::firstOrCreate(
                    ['user_id' => $user->id, 'flipbook_id' => $p->id],
                    ['prints_allowed' => $PRINTS_PURCHASE, 'prints_used' => 0]
                );
                if ($perm->prints_allowed < $PRINTS_PURCHASE) {
                    $perm->update(['prints_allowed' => $PRINTS_PURCHASE]);
                }
            }
        }

        // Retornar SIEMPRE datos para correos al usuario
        return [
            'subscriptionDetails'    => $subscriptionDetails,
            'subscriptionActivation' => $subscriptionActivation,
            'magazineActivations'    => $magazineActivations,
        ];
    }

    /**
     * Crear o extender suscripción del usuario.
     */
    protected function createOrUpdateSubscription($user, SubscriptionPlan $plan): Subscription
    {
        $existing = Subscription::where('user_id', $user->id)
            ->where('subscription_plan_id', $plan->id)
            ->where('end_date', '>=', now())
            ->first();

        if ($existing) {
            $existing->end_date   = Carbon::parse($existing->end_date)->addMonths((int)$plan->duration);
            $existing->total_cost = (float)$existing->total_cost + (float)$plan->price;
            $existing->save();
            return $existing;
        }

        return Subscription::create([
            'user_id'               => $user->id,
            'subscription_plan_id'  => $plan->id,
            'start_date'            => now(),
            'end_date'              => now()->addMonths((int)$plan->duration),
            'total_cost'            => (float)$plan->price,
            'status'                => 'active',
        ]);
    }

    /**
     * Cancel URL handler.
     */
    public function paymentCancel()
    {
        session()->forget('paypal_order_id');
        return redirect('/tienda')->with('error', 'Pago cancelado.');
    }

/**
 * Construye los ítems y el desglose de montos para PayPal.
 * Incluye un recargo del 10 % adicional sobre el monto neto (subtotal - descuento).
 */
protected function buildPaypalItemsAndAmount($cartItems, float $discount = 0.0): array
{
    $fmt = fn ($n) => number_format((float)$n, 2, '.', '');

    $items = [];
    $subtotal = 0.0;

    foreach ($cartItems as $line) {
        $purch     = $line->purchasable;
        $qty       = (int)($line->quantity ?? 1);
        $unitPrice = (float)($purch->price ?? 0);
        $lineTotal = $unitPrice * $qty;
        $subtotal += $lineTotal;

        if ($purch instanceof \App\Models\Flipbook) {
            $name = "Flipbook: " . mb_substr($purch->title ?? ('ID '.$purch->id), 0, 120);
            $sku  = "FLIPBOOK-{$purch->id}";
        } elseif ($purch instanceof \App\Models\SubscriptionPlan) {
            $name = "Suscripción: " . mb_substr($purch->name ?? ('Plan '.$purch->id), 0, 120);
            $sku  = "SUBPLAN-{$purch->id}";
        } else {
            $name = "Producto: " . mb_substr(($purch->name ?? $purch->title ?? 'Artículo'), 0, 120);
            $sku  = "ITEM-".($purch->id ?? uniqid());
        }

        $items[] = [
            "name"        => $name,
            "sku"         => $sku,
            "unit_amount" => ["currency_code" => "MXN", "value" => $fmt($unitPrice)],
            "quantity"    => (string)$qty,
            "category"    => "DIGITAL_GOODS",
        ];
    }

    // Variables base
    $taxTotal     = 0.0;
    $shipping     = 0.0;
    $insurance    = 0.0;
    $shippingDisc = 0.0;

    // Validar descuento
    $discount = max(0.0, min($discount, $subtotal));

    // ✅ Calcular base neta (subtotal - descuento)
    $baseForSurcharge = $subtotal - $discount;

    // --- NUEVO: recargo del 10 % sobre el total neto ---
    $surchargeRate = 0.10;
    $surcharge = $baseForSurcharge * $surchargeRate;

    // Calcular total general
    $grandTotal = $baseForSurcharge + $surcharge + $taxTotal + $shipping + $insurance - $shippingDisc;

    // 🧾 LOGS DE DEPURACIÓN
    Log::info('🧾 [PayPal Breakdown]', [
        'subtotal'   => $subtotal,
        'discount'   => $discount,
        'base_neta'  => $baseForSurcharge,
        'surcharge'  => $surcharge,
        'grandTotal' => $grandTotal,
    ]);

    // Construcción del payload principal
    $amountPayload = [
        "currency_code" => "MXN",
        "value"         => $fmt($grandTotal),
        "breakdown"     => [
            "item_total" => ["currency_code" => "MXN", "value" => $fmt($subtotal)],
            "handling"   => ["currency_code" => "MXN", "value" => $fmt($surcharge)], // 💰 recargo visible
        ],
    ];

    // Campos opcionales si aplican
    if ($discount > 0) {
        $amountPayload["breakdown"]["discount"] = ["currency_code" => "MXN", "value" => $fmt($discount)];
    }
    if ($taxTotal > 0) {
        $amountPayload["breakdown"]["tax_total"] = ["currency_code" => "MXN", "value" => $fmt($taxTotal)];
    }
    if ($shipping > 0) {
        $amountPayload["breakdown"]["shipping"] = ["currency_code" => "MXN", "value" => $fmt($shipping)];
    }
    if ($insurance > 0) {
        $amountPayload["breakdown"]["insurance"] = ["currency_code" => "MXN", "value" => $fmt($insurance)];
    }
    if ($shippingDisc > 0) {
        $amountPayload["breakdown"]["shipping_discount"] = ["currency_code" => "MXN", "value" => $fmt($shippingDisc)];
    }

    // 🔍 LOG FINAL
    Log::info('💰 [PayPal Amount Payload]', [
        'payload' => $amountPayload,
    ]);

    return [$items, $amountPayload];
}



    /**
     * Arma items y totales para el correo de soporte.
     */
    protected function composeOrderEmailData(Order $order): array
    {
        $items = [];
        $subtotal = 0.0;
        $money = fn ($n) => round((float)$n, 2);

        foreach ($order->purchasableItems as $p) {
            $qty   = (int)($p->pivot->quantity ?? 1);
            $name  = $p instanceof Flipbook
                ? "Flipbook: " . ($p->title ?? "ID {$p->id}")
                : ($p->name ?? $p->title ?? "Artículo");
            $unit  = (float)($p->price ?? 0);
            $line  = $money($unit * $qty);
            $subtotal += $line;

            $items[] = [
                'quantity'    => $qty,
                'description' => $name,
                'unit_price'  => $money($unit),
                'line_total'  => $line,
                'type'        => class_basename($p),
            ];
        }

        foreach ($order->subscriptionPlans as $plan) {
            $qty   = (int)($plan->pivot->quantity ?? 1);
            $name  = "Suscripción: " . ($plan->name ?? "Plan {$plan->id}");
            $unit  = (float)($plan->price ?? 0);
            $line  = $money($unit * $qty);
            $subtotal += $line;

            $items[] = [
                'quantity'    => $qty,
                'description' => $name,
                'unit_price'  => $money($unit),
                'line_total'  => $line,
                'type'        => 'SubscriptionPlan',
            ];
        }

        // Descuento: si lo guardas explícito en la orden, úsalo; si no, dedúcelo:
        $discount = 0.0;
        if (!empty($order->code_coupon)) {
            $calc = $subtotal - (float)$order->total_paid; // asumiendo sin impuestos/ni envío
            if ($calc > 0) {
                $discount = $money($calc);
            }
        }

        $tax      = 0.0;
        $shipping = 0.0;
        $total    = $money($subtotal - $discount + $tax + $shipping);

        return [
            'items'  => $items,
            'totals' => [
                'subtotal' => $money($subtotal),
                'discount' => $discount,
                'tax'      => $tax,
                'shipping' => $shipping,
                'total'    => $total,
            ],
        ];
    }
}
