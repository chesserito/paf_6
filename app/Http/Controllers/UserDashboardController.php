<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Flipbook;
use App\Models\ActivationKey;
use App\Models\Order;
use App\Models\Subscription;
use Inertia\Inertia;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Mail\BillingDocumentsReceived;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use App\Models\SubscriptionPlan; 


class UserDashboardController extends Controller
{
    /**
     * Muestra el dashboard del usuario con la información relevante.
     *
     * @return \Inertia\Response
     */

    // UserDashboardController.php
    public function dashboard(Request $request)
    {
       // Log::info('Método dashboard llamado para el usuario.', ['user_id' => $request->user()->id]);
    
        $user = $request->user();
    
        // 🔥 Forzar recarga de la suscripción desde la base de datos
        $subscriptions = Subscription::where('user_id', $user->id)
            ->with('subscriptionPlan')
            ->where('end_date', '>=', now())
            ->orderByDesc('end_date')
            ->get();

    
        // Validar si la suscripción está activa y no ha expirado
        $isSubscribed = $subscriptions->isNotEmpty();

    
     //   Log::info('Suscripción cargada.', [
    //        'isSubscribed' => $isSubscribed,
    //        'subscription_plan' => $subscription->subscriptionPlan->name ?? 'No disponible',
    //        'end_date' => $subscription->end_date ?? 'No disponible',
    //    ]);
    
        // 🔥 Obtener órdenes del usuario con productos y suscripciones
        $orders = Order::where('user_id', $user->id)
            ->with(['purchasableItems', 'purchasableSubscriptionPlans'])
            ->orderBy('created_at', 'desc')
            ->get();
    
  //      Log::info('Órdenes recuperadas para el usuario.', ['orders_count' => $orders->count()]);
    
        // Última versión de la aplicación
        $latestVersion = \App\Models\Version::orderBy('created_at', 'desc')->first();
        $appVersion = $latestVersion ? [
            'version' => $latestVersion->version,
            'url' => url('/download/latest'),
        ] : null;
    
        return Inertia::render('User/Dashboard', [
            'subscriptions' => $subscriptions->toArray(),
            'isSubscribed' => $isSubscribed,
            'auth' => [
                'user' => $user->toArray(),
            ],
            'orders' => $orders,
            'appVersion' => $appVersion,
        ]);

    }    
    
               
    // Obtener los pedidos del usuario
    public function getOrders()
    {
        $user = Auth::user();
    //    Log::info('Usuario autenticado:', ['user_id' => $user->id]);
    
        // Obtener los pedidos del usuario con flipbooks y subscriptionPlans
        $orders = Order::where('user_id', $user->id)
            ->with(['purchasableItems', 'purchasableSubscriptionPlans'])
            ->get();
    
    //    Log::info('Órdenes recuperadas para el usuario:', ['orders' => $orders]);
    
        // Mapeo de órdenes para enviar al frontend
        $mappedOrders = $orders->map(function ($order) {
   //         Log::info('Detalles de la orden:', [
   //             'order_id' => $order->id,
    //            'paypal_order_id' => $order->paypal_order_id,
    //            'created_at' => $order->created_at,
    ////            'total_paid' => $order->total_paid,
    //        ]);
    
            // Combinar flipbooks y suscripciones
            $items = $order->purchasableItems->merge($order->purchasableSubscriptionPlans)->map(function ($item) {
                $productName = $item instanceof \App\Models\Flipbook ? $item->title : $item->name;
                return [
                    'product_name' => $productName ?? 'Producto no disponible',
                    'quantity' => $item->pivot->quantity ?? 1,
                ];
            });
    
            return [
                'id' => $order->id,
                'paypal_order_id' => $order->paypal_order_id ?? 'ID de PayPal no disponible',
                'date' => $order->created_at ? $order->created_at->format('d/m/Y') : 'Fecha no disponible',
                'items' => $items,
                'total' => $order->total_paid ?? 'Total no disponible',
            ];
        });
    
     //   Log::info('Órdenes mapeadas para el frontend:', ['mappedOrders' => $mappedOrders]);
    
        // Enviar los pedidos al frontend usando Inertia
        return Inertia::render('UserDashboard/Orders', [
            'orders' => $mappedOrders,
        ]);
    }
    
    
    /**
     * Obtiene los flipbooks comprados por el usuario.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPurchasedFlipbooks()
    {
        $user = Auth::user();

        // Solo flipbooks con clave de activación tipo 'purchase'
        $activationFlipbooks = ActivationKey::where('user_id', $user->id)
            ->where('source', 'purchase')
            ->with('flipbook')
            ->get()
            ->pluck('flipbook')
            ->filter() // eliminar nulos
            ->unique('id')
            ->values();

        return Inertia::render('UserDashboard/Flipbooks', [
            'purchasedFlipbooks' => $activationFlipbooks,
        ]);
    }

    public function getPurchasedFlipbooksGrouped(Request $request)
    {
        $user = $request->user();

        // 1. Obtener los flipbooks comprados formalmente mediante orden completada
        $flipbooks = DB::table('flipbooks')
            ->join('order_purchasable_item', function ($join) {
                $join->on('flipbooks.id', '=', 'order_purchasable_item.purchasable_id')
                    ->where('order_purchasable_item.purchasable_type', '=', \App\Models\Flipbook::class);
            })
            ->join('orders', 'orders.id', '=', 'order_purchasable_item.order_id')
            ->leftJoin('publications', 'flipbooks.publication_id', '=', 'publications.id')
            ->where('orders.user_id', $user->id)
            ->where('orders.status', 'completed')
            ->select(
                'flipbooks.id',
                'flipbooks.title',
                'flipbooks.description',
                'flipbooks.cover_image',
                'flipbooks.created_at',
                'flipbooks.publication_id',
                'publications.name as publication_name'
            )
            ->orderBy('flipbooks.created_at', 'desc')
            ->get();

        // 2. Agrupar por nombre de publicación (o "Sin publicación")
        $grouped = $flipbooks->groupBy(fn($f) => $f->publication_name ?? 'Sin publicación');

        // 3. Formatear estructura
        $result = $grouped->map(function ($group, $name) {
            return [
                'publication' => $name,
                'flipbooks' => $group->values(),
            ];
        })->values();

        return Inertia::render('UserDashboard/FlipbooksGroupedByPublication', [
            'flipbooksByPublication' => $result,
        ]);
    }
    
    
    /**
     * Muestra la suscripción actual del usuario.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSubscription()
    {
        $user = Auth::user();
        $subscription = $user->subscription;

        return response()->json($subscription);
    }

    
    /**
     * Muestra las claves de activación y enlaces de descarga,
     */
    public function showActivations()
    {
        $user = Auth::user();

        // Traer todas las activaciones del usuario sin separar por source
        $userActivations = ActivationKey::where('user_id', $user->id)
            ->with('flipbook.publication') // para que Vue pueda filtrar
            ->get();

        $mapActivation = fn($actKey) => [
            'id'                => $actKey->id,
            'product_name'      => $actKey->flipbook?->title ?? 'Flipbook no disponible',
            'activation_key'    => $actKey->key,
            'numact'            => $actKey->numact,
            'exe_pc_path'       => $actKey->flipbook?->exe_pc_path,
            'exe_usb_path'      => $actKey->flipbook?->exe_usb_path,
            'pc_download_url'   => $actKey->flipbook?->exe_pc_path ? url('/storage/' . $actKey->flipbook->exe_pc_path) : null,
            'usb_download_url'  => $actKey->flipbook?->exe_usb_path ? url('/storage/' . $actKey->flipbook->exe_usb_path) : null,
            'publication_name'  => $actKey->flipbook?->publication?->name ?? 'Desconocida',
        ];

        return Inertia::render('User/Claves', [
            'activations' => $userActivations->map($mapActivation),
        ]);
    }




    /**
     * Muestra llos flipbooks efectivamente comprados o de suscripción del usuario
     * 
     */
    public function showOfflineActivation()
    {
        $user = Auth::user();

        // 1. Obtener los flipbooks del usuario a partir de activation_keys
        //    Aquí tomamos todos los flipbook_id que el usuario tenga en su ActivationKey.
        $flipbookIds = \App\Models\ActivationKey::where('user_id', $user->id)
            ->pluck('flipbook_id')
            ->unique(); // Para evitar IDs repetidos

        // 2. Cargar la info de esos flipbooks
        $flipbooks = \App\Models\Flipbook::whereIn('id', $flipbookIds)
            ->select('id', 'title')
            ->get();

        // 3. Renderizar la vista OfflineActivation.vue con esa lista
        return Inertia::render('User/OfflineActivation', [
            'flipbooks' => $flipbooks,
        ]);
    }

    public function facturacion(Request $request)
    {
        $user = $request->user();

        // Obtener las órdenes del usuario para llenar el selector
        $orders = Order::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'date' => $order->created_at->format('d/m/Y'),
                    'total' => $order->total_paid,
                ];
            });

        return Inertia::render('User/Facturacion', [
        'orders' => $orders,
        'uploadUrl' => route('user.facturacion.upload'),
        ]);

    }

    public function uploadFacturacion(Request $request)
    {
        $request->validate([
            'order_id' => 'nullable|exists:orders,id',
            'pdf_constancia' => 'required|file|mimes:pdf|max:5120',
            'comprobante_pago' => 'nullable|file|mimes:pdf,jpeg,png,jpg|max:5120',
        ]);

        $user = $request->user();

        $pdfPath = $request->file('pdf_constancia')->store('billing_docs/' . $user->id, 'private');
        $comprobantePath = null;
        if ($request->hasFile('comprobante_pago')) {
            $comprobantePath = $request->file('comprobante_pago')->store('billing_docs/' . $user->id, 'private');
        }

        // Consulta la orden con items si se proporcionó order_id
        $order = null;
        if ($request->filled('order_id')) {
            $order = Order::with(['purchasableItems', 'purchasableSubscriptionPlans'])
                        ->find($request->order_id);
        }

        $data = [
            'user' => $user,
            'order' => $order,
            'pdf_constancia_path' => $pdfPath,
            'comprobante_pago_path' => $comprobantePath,
        ];

        Mail::to('pilloavila@gmail.com')->send(new BillingDocumentsReceived($data));

        return back()->with('success', 'Documentos enviados correctamente.');
    }

    //Métodos para la impresoraPAF

    public function getAllUserFlipbooks(Request $request)
    {
        $user = $request->user();

        $flipbooks = DB::table('flipbooks')
            ->join('print_permissions', function ($j) use ($user) {
                $j->on('flipbooks.id', '=', 'print_permissions.flipbook_id')
                ->where('print_permissions.user_id', '=', $user->id);
            })
            ->leftJoin('publications', 'flipbooks.publication_id', '=', 'publications.id')
            ->select(
                'flipbooks.id',
                'flipbooks.title',
                'flipbooks.description',
                'flipbooks.cover_image',
                'flipbooks.created_at',
                'publications.name as publication_name',
                'print_permissions.prints_allowed',
                'print_permissions.prints_used',
                DB::raw("print_permissions.prints_allowed - print_permissions.prints_used as prints_remaining"),
                DB::raw("'print_permissions' as source")
            )
            ->orderByDesc('flipbooks.created_at')
            ->get()
            ->groupBy(fn($f) => $f->publication_name ?? 'Sin publicación')
            ->map(fn($group, $pub) => [
                'publication' => $pub,
                'flipbooks'   => $group->map(fn($f) => [
                    'id'               => $f->id,
                    'title'            => $f->title,
                    'description'      => $f->description,
                    'cover_image'      => $f->cover_image ? asset("storage/{$f->cover_image}") : null,
                    'created_at'       => $f->created_at,
                    'prints_allowed'   => (int) $f->prints_allowed,
                    'prints_used'      => (int) $f->prints_used,
                    'prints_remaining' => max(0, (int) $f->prints_allowed - (int) $f->prints_used),
                    'source'           => $f->source,
                    'can_print'        => ((int) $f->prints_allowed - (int) $f->prints_used) > 0,
                ])->values(),
            ])
            ->values();

        return response()->json($flipbooks);
    }



}
