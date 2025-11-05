<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\Flipbook;
use App\Models\Category;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Illuminate\Support\Facades\Mail;
use App\Mail\UserCreatedMail;
use Carbon\Carbon;
use App\Models\ActivationKey;
use App\Mail\ResendCredentialsMail;
use App\Mail\FlipbookPurchaseMail;
use App\Mail\SubscriptionAssignedMail;
use App\Mail\MagazineAssignedMail;
use Illuminate\Support\Str;
use App\Models\PrintPermission;



class AdminDashboardController extends Controller
{

    public function __construct(User $user, Subscription $subscription, bool $isNewUser = false, $password = null, $activationKey = null)
    {
        $this->user = $user;
        $this->subscription = $subscription;
        $this->isNewUser = $isNewUser;
        $this->password = $password; // La contraseña si es usuario nuevo
        $this->activationKey = $activationKey;
    }

    // Método para mostrar el dashboard del administrador
    public function getDashboardData()
    {
        $userCount = User::count();
        $flipbookCount = Flipbook::count();
        $categoryCount = Category::count();

        return Inertia::render('Admin/Dashboard', [
            'userCount' => $userCount,
            'flipbookCount' => $flipbookCount,
            'categoryCount' => $categoryCount,
        ]);
    }

    // Listar usuarios con filtros y paginación
    public function listUsers(Request $request)
    {
        try {

            // Obtener parámetros de búsqueda y filtrado
            $search = $request->input('search');
            $subscriptionStatus = $request->input('subscription_status');
            $startDate = $request->input('start_date');
            $endDate = $request->input('end_date');

            // Construir la consultaa
            $query = User::with('subscriptions.subscriptionPlan.publication');



            // Aplicar filtros
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('id', $search);
                });
            }

            if ($subscriptionStatus === 'subscribed') {
                $query->whereHas('subscription', function ($q) {
                    $q->where('end_date', '>=', now());
                });
            } elseif ($subscriptionStatus === 'unsubscribed') {
                $query->where(function ($q) {
                    $q->whereDoesntHave('subscription')
                        ->orWhereHas('subscription', function ($q) {
                            $q->where('end_date', '<', now());
                        });
                });
            }

            if ($startDate) {
                $query->whereDate('created_at', '>=', $startDate);
            }

            if ($endDate) {
                $query->whereDate('created_at', '<=', $endDate);
            }

            // Obtener los usuarios paginados
            $users = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();


            // Renderizar la vista Inertia con los datos de los usuarios y los filtros actuales
            return Inertia::render('Admin/Users/Index', [
                'users' => $users,
                'filters' => [
                    'search' => $search,
                    'subscription_status' => $subscriptionStatus,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                ],
            ]);
        } catch (\Exception $e) {

            // Pasar el mensaje de error y el rastro de la pila a la vista de Error
            return Inertia::render('Error', [
                'message' => 'Error al obtener los usuarios.',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }


    // Crear un usuario nuevo
    public function createUser()
    {
        $subscriptionPlans = SubscriptionPlan::all(); // Obtener todos los planes de suscripción
    
        return Inertia::render('Admin/Users/Create', [
            'subscriptionPlans' => $subscriptionPlans,
        ]);
    }

    // Almacenar un nuevo usuario
    public function storeUser(Request $request)
    {
        try {
    
            $validatedData = $request->validate([
                'name'                  => 'required|string|max:255',
                'email'                 => 'required|string|email|max:255|unique:users',
                'phone'                 => 'required|string|max:20',
                'password'              => 'required|string|min:8|confirmed',
                'subscription_plan_ids' => 'nullable|array',
                'subscription_plan_ids.*' => 'exists:subscription_plans,id',

            ]);
    
            // Crear usuario en la base de datos
            $user = User::create([
                'name'                  => $validatedData['name'],
                'email'                 => $validatedData['email'],
                'phone'                 => $validatedData['phone'],
                'password'              => Hash::make($validatedData['password']),
                'email_verified_at'     => now(), 
                'password_changed'      => true, 
            ]);
            
    
            // Si NO hay suscripción => enviar solo correo de credenciales
            if (empty($validatedData['subscription_plan_id'])) {
                // Enviar un correo con credenciales
                Mail::to($user->email)->send(new UserCreatedMail($user, $validatedData['password'], []));

            } else {
                // SI HAY suscripción => assignSubscriptionToUser con $isNewUser = true, $tempPassword
                foreach ($validatedData['subscription_plan_ids'] as $planId) {
                    $this->assignSubscriptionToUser($user, $planId, $isNewUser = true, $validatedData['password']);
                }
                // Con este método, se envía un SOLO correo (SubscriptionAssignedMail)
                // que incluye credenciales y suscripción, y la clave del flipbook más reciente
            }
    
            return redirect()->route('admin.users.index')->with('success', 'Usuario creado con éxito.');
        } catch (\Exception $e) {

            return redirect()->back()->with('error', 'Error al crear el usuario.');
        }
    }
    

    // Editar un usuario
    public function editUser(User $user)
    {
        try {
            // Cargar TODAS las suscripciones del usuario con su plan
            $user->load('subscriptions.subscriptionPlan');

            $subscriptionPlans = SubscriptionPlan::all();

            return Inertia::render('Admin/Users/Edit', [
                'user' => $user,
                'subscriptionPlans' => $subscriptionPlans,
            ]);
        } catch (\Exception $e) {
            return Inertia::render('Error', ['message' => 'Error al cargar el usuario.']);
        }
    }


    public function updateUser(Request $request, $id)
    {
        try {
            // 1️⃣ Validación de datos
            $rules = [
                'name'  => 'required|string|max:255',
                'email' => 'required|email|max:255',
                'phone' => 'nullable|string|max:20',
                'password' => 'nullable|confirmed|min:8',
                'subscriptions' => 'nullable|array',
                'subscriptions.*.plan_id'  => 'required|exists:subscription_plans,id',
                'subscriptions.*.end_date' => 'nullable|date|after:today',
                'remove_all_subscriptions' => 'sometimes|boolean',
            ];
            $data = $request->validate($rules);

            // 2️⃣ Cargar usuario con relaciones
            $user = User::with('subscriptions')->findOrFail($id);

            DB::transaction(function () use ($user, $data) {
                // 3️⃣ Datos básicos
                $user->update([
                    'name'  => $data['name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'] ?? null,
                ]);

                if (!empty($data['password'])) {
                    $user->password = Hash::make($data['password']);
                    $user->save();
                }

                // 4️⃣ Eliminar todas si está marcado
                if (!empty($data['remove_all_subscriptions'])) {
                    $user->subscriptions()->delete();
                    return;
                }

                // 5️⃣ Si no se mandaron cambios, salir
                if (!array_key_exists('subscriptions', $data)) {
                    return;
                }

                $keepIds = [];

                foreach ($data['subscriptions'] as $subData) {
                    $plan = SubscriptionPlan::findOrFail($subData['plan_id']);

                    $endDate = $subData['end_date']
                        ? Carbon::parse($subData['end_date'])
                        : now()->addMonths($plan->duration);

                    $subscription = Subscription::updateOrCreate(
                        [
                            'user_id' => $user->id,
                            'subscription_plan_id' => $plan->id,
                        ],
                        [
                            'start_date' => now(),
                            'end_date'   => $endDate,
                            'status'     => 'active',
                            'total_cost' => $plan->price,
                        ]
                    );

                    $keepIds[] = $subscription->id;
                }

                // 6️⃣ Eliminar suscripciones no incluidas en el nuevo arreglo
                $user->subscriptions()
                    ->whereNotIn('id', $keepIds)
                    ->delete();
            });

            return redirect('/admin/users')->with('success', 'Usuario actualizado con éxito.');
        } catch (\Exception $e) {
            return redirect('/admin/users')->with('error', 'Error al actualizar el usuario.');
        }
    }




    
  
    // Eliminar un usuario
    public function destroyUser(User $user)
    {
        try {

            DB::beginTransaction();

            if ($user->subscription) {
                $user->subscription->delete();
                //Log::info('Suscripción eliminada para el usuario.', ['user_id' => $user->id]);
            }

            foreach ($user->carrito as $carritoItem) {
                $carritoItem->delete();
            }

            $user->delete();

            DB::commit();

            return redirect()->route('admin.users.index')->with('success', 'Usuario eliminado con éxito.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error al eliminar el usuario.');
        }
    }

/**
 * Asigna una suscripción PLUS a un usuario:
 * 1) Crea el registro en subscriptions
 * 2) Genera ActivationKey si aplica
 * 3) Crea el PrintPermission (5 impresiones)
 * 4) Vincula el flipbook más reciente en la pivot flipbook_user
 * 5) Envía el correo de SubscriptionAssignedMail
 */
protected function assignSubscriptionToUser(
    User $user,
    $subscription_plan_id,
    bool $isNewUser = false,
    $tempPassword = null
) {
    DB::transaction(function () use ($user, $subscription_plan_id, $isNewUser, $tempPassword) {
        // 1) Crear la suscripción
        $plan = SubscriptionPlan::findOrFail($subscription_plan_id);
        $subscription = Subscription::create([
            'user_id'              => $user->id,
            'subscription_plan_id' => $plan->id,
            'start_date'           => now(),
            'end_date'             => now()->addMonths($plan->duration),
            'total_cost'           => $plan->price,
            'status'               => 'active',
        ]);

        // Flipbook más reciente con archivo
        $latestFlipbook = Flipbook::whereNotNull('file_path')
            ->orderBy('created_at', 'desc')
            ->first();

        $activationKeyData = null;

        // 2) Generar ActivationKey si el plan lo permite
        if ($plan->allowsActivationKeys() && $latestFlipbook) {
            $existingKey = ActivationKey::firstOrCreate(
                ['user_id' => $user->id, 'flipbook_id' => $latestFlipbook->id],
                [
                    'key'     => $this->generateWpStyleActivationKey(
                        $latestFlipbook->title,
                        $user->name,
                        '',
                        $user->email,
                        'AssignedBySubscription'
                    ),
                    'source'  => 'subscription',
                    'blocked' => false,
                    'numact'  => 5,
                ]
            );

            $activationKeyData = [
                'flipbook_title'   => $latestFlipbook->title,
                'activation_key'   => $existingKey->key,
                'flipbook_pc_path' => asset('storage/' . $latestFlipbook->exe_pc_path),
                'flipbook_usb_path'=> asset('storage/' . $latestFlipbook->exe_usb_path),
            ];
        }

        // 3) Registrar permiso de impresión (5 impresiones para PLUS)
        if ($plan->allowsPrint() && $latestFlipbook) {
            PrintPermission::firstOrCreate(
                ['user_id' => $user->id, 'flipbook_id' => $latestFlipbook->id],
                ['prints_allowed' => 5, 'prints_used' => 0]
            );
        }

        // 4) Vincular en pivot flipbook_user
        if ($latestFlipbook) {
            $user->ownedFlipbooks()->syncWithoutDetaching([
                $latestFlipbook->id => ['source' => 'subscription']
            ]);
        }

        // 5) Enviar correo
        Mail::to($user->email)->send(new SubscriptionAssignedMail(
            $user,
            $subscription,
            $isNewUser,
            $tempPassword,
            $activationKeyData
        ));
    });
}





    //** */
    //** SISTEMA DE CREACION DE CLAVES PARA EL USUARIO
    //** */

    /**
     * Renderiza el formulario de creación de claves manuales.
     */
    public function showManualKeyCreator()
    {
        $publications = \App\Models\Publication::all(['id', 'name']);
        return Inertia::render('Admin/ActivationKeys/ManualCreator', compact('publications'));
    }


    /**
     * Busca usuarios por email.
     */
    public function searchUserByEmail(Request $request)
    {
        $email = $request->input('email', '');


        $users = User::where('email', 'like', "%{$email}%")
            ->select('id', 'name', 'email')
            ->limit(10)
            ->get();


        return response()->json($users);
    }


    /**
     * Busca flipbooks por título.
     */
    public function searchFlipbooksByTitle(Request $request)
    {
        $title = $request->input('title', '');
        $publication_id = $request->input('publication_id'); // <-- Nuevo

        $query = Flipbook::where('title', 'like', "%{$title}%");
        if ($publication_id) {
            $query->where('publication_id', $publication_id);
        }
        $flipbooks = $query->select('id', 'title')->limit(15)->get();

        return response()->json($flipbooks);
    }


    /**
     * Almacena claves de activación manualmente asignadas, registra permisos de impresión
     * y vincula el flipbook al usuario en la tabla pivot flipbook_user.
     */
    public function storeManualKeys(Request $request)
    {
        // 1) Validar entrada
        $validatedData = $request->validate([
            'user_id'        => 'required|exists:users,id',
            'flipbook_ids'   => 'required|array',
            'flipbook_ids.*' => 'exists:flipbooks,id',
            'publication_id' => 'required|exists:publications,id',
        ]);

        $user = User::findOrFail($validatedData['user_id']);
        $magazineActivations = [];

        foreach ($validatedData['flipbook_ids'] as $flipbookId) {
            $flipbook = Flipbook::find($flipbookId);

            // Solo asigna si pertenece a la publicación seleccionada
            if (! $flipbook || $flipbook->publication_id != $validatedData['publication_id']) {
                continue;
            }

            // 2) ActivationKey (crear si no existe)
            $activationKey = ActivationKey::firstOrCreate(
                ['user_id'     => $user->id, 'flipbook_id' => $flipbook->id],
                [
                    'key'     => $this->generateWpStyleActivationKey(
                                    $flipbook->title,
                                    $user->name,
                                    '',
                                    $user->email,
                                    'ManualAdmin'
                                ),
                    'source'  => 'purchase',
                    'blocked' => false,
                    'numact'  => 5,
                ]
            );

            // 3) PrintPermission (5 impresión para compra manual)
            PrintPermission::firstOrCreate(
                ['user_id' => $user->id, 'flipbook_id' => $flipbook->id],
                ['prints_allowed' => 5, 'prints_used' => 0]
            );

            // 4) Pivot flipbook_user: marca que el usuario “posee” este flipbook
            $user->ownedFlipbooks()->syncWithoutDetaching([
                $flipbook->id => ['source' => 'manual']
            ]);

            // 5) Preparar datos para el correo
            $magazineActivations[] = [
                'flipbook_title'    => $flipbook->title,
                'activation_key'    => $activationKey->key,
                'flipbook_pc_path'  => asset('storage/' . $flipbook->exe_pc_path),
                'flipbook_usb_path' => asset('storage/' . $flipbook->exe_usb_path),
            ];
        }

        // Si no hay activaciones válidas, error
        if (empty($magazineActivations)) {
            return redirect()->back()->with('error', 'No se seleccionaron flipbooks válidos para la publicación.');
        }

        // 6) Enviar correo con las claves y paths de descarga
        Mail::to($user->email)->send(new FlipbookPurchaseMail($user, $magazineActivations));

        return redirect()->back()->with('success', 'Claves asignadas, permisos registrados y correo enviado.');
    }


    

    // Reutiliza tu método generador:
    protected function generateWpStyleActivationKey(
        string $prodname,
        string $username,
        string $usercomp,
        string $useremail,
        $orderId
    ): string {
        $SB = strtoupper(md5($prodname . $username . $usercomp . $useremail . $orderId . date(DATE_W3C)));
        $SR = date('Ymd') . '-' . substr($SB, 1, 4) . '-' . substr($SB, 6, 4) . '-' . substr($SB, 12, 4);
        return str_replace('0', 'H', $SR);
    }
    

    public function showUserActivations()
    {
        // Renderiza la vista Inertia que tendrá la búsqueda y la lista de claves.
        return Inertia::render('Admin/ActivationKeys/UserActivations');
    }
    

    /**
     * getUserActivationsByEmail:
     * Recibe un correo, busca el user y retorna sus claves de activación
     * (tanto purchase como subscription, según tu lógica).
     */
    public function viewUserActivationsPage()
    {
        // Simplemente retornas la vista de Inertia
        return Inertia::render('Admin/ActivationKeys/UserActivations');
    }
    

    public function getUserActivationsByEmail(Request $request)
    {
        $email = $request->input('email', '');

        if (!$email) {
            return response()->json([
                'error' => 'Por favor proporciona un email.'
            ], 400);
        }
    
        // Buscar al usuario por email EXACTO o LIKE
        // Si quieres coincidencia parcial:
        $user = User::where('email', 'like', "%{$email}%")->first();
    
        if (!$user) {

            return response()->json([
                'error' => 'No se encontró un usuario con ese correo.'
            ], 404);
        }
    
        // Obtener las claves de activación con su flipbook
        // Podrías hacer paginación en servidor con ->paginate(10), 
        // pero aquí iremos con la lista completa y harás paginación local en Vue.
        $activationKeys = ActivationKey::where('user_id', $user->id)
            ->with('flipbook:id,title')
            ->orderBy('id', 'desc')
            ->get();
    
        // Prepara la estructura que enviarás al frontend
        $data = [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'activation_keys' => [],
        ];
            
        foreach ($activationKeys as $ak) {
            $data['activation_keys'][] = [
                'flipbook_id'     => $ak->flipbook_id,        // 👈 nuevo
                'flipbook_title'  => $ak->flipbook ? $ak->flipbook->title : 'N/A',
                'activation_key'  => $ak->key,
                'numact'          => $ak->numact,
                'source'          => $ak->source,
            ];
        }



        return response()->json($data, 200);
    }


    //enviar correo de claves
    public function regenerateAndSendUserCredentials($id)
    {
        try {
            // 1. Buscar al usuario
            $user = User::findOrFail($id);
    
            // 2. Generar una nueva contraseña
            $newPassword = str()->random(10);
            $user->password = Hash::make($newPassword);
            $user->save();

            // 3. Marcar verificación y password_changed
            $user->email_verified_at = now();
            $user->password_changed  = true;

            $user->save();
    
            // Obtener las claves de activación
            $activationKeys = ActivationKey::where('user_id', $user->id)
                ->with('flipbook:id,title')
                ->get();
    
            // Formatear claves para la plantilla
            $activationKeysList = $activationKeys->map(function ($key) {
                return [
                    'flipbook_title' => $key->flipbook ? $key->flipbook->title : 'N/A',
                    'activation_key' => $key->key,
                    'numact' => $key->numact,
                    'source' => $key->source,
                ];
            });
    
            // **Enviar el correo usando la nueva plantilla**
            Mail::to($user->email)->send(new ResendCredentialsMail($user, $newPassword, $activationKeysList));
    
            return response()->json(['message' => 'Credenciales regeneradas y enviadas con éxito.'], 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error al regenerar credenciales.'], 500);
        }
    }


    //Al copiar crea la contraseña y marca los campos de email_verified_at y passoword_changed en true
    public function copyCredentials($id)
    {
        // 1. Buscar usuario
        $user = User::findOrFail($id);
    
        // 2. Generar nueva contraseña
        $newPassword = Str::random(10);
        $user->password = Hash::make($newPassword);
    
        // 3. Marcar verificación y password_changed
        $user->email_verified_at = now();
        $user->password_changed = true;
        $user->save();
    
        // 4. Armar el texto que deseas copiar (email y contraseña)
        $textoCredenciales = "Correo: {$user->email}\nContraseña: {$newPassword}";
    
        // 5. Retornar el texto en la respuesta JSON
        return response()->json([
            'credentials' => $textoCredenciales
        ], 200);
    }
    

    //Se encarga de enviar el correo con la información al usuario
    /**
     * Asigna un flipbook “de revista” al usuario, genera (o reutiliza) su ActivationKey
     * y registra el permiso de impresión (1 print por compra individual).
     */
    protected function assignMagazineToUser(
        User $user,
        Flipbook $flipbook,
        bool $isNewUser = false,
        ?string $tempPassword = null
    ) {
        DB::transaction(function () use ($user, $flipbook, $isNewUser, $tempPassword) {
            // 1) Generar o recuperar ActivationKey
            $activation = ActivationKey::firstOrCreate(
                ['user_id' => $user->id, 'flipbook_id' => $flipbook->id],
                [
                    'key'     => $this->generateWpStyleActivationKey(
                                    $flipbook->title,
                                    $user->name,
                                    '',
                                    $user->email,
                                    'AssignedManually'
                                ),
                    'source'  => 'manual',
                    'blocked' => false,
                    'numact'  => 5,
                ]
            );

            // 2) Registrar permiso de impresión (5 impresiones por compra suelta)
            PrintPermission::firstOrCreate(
                ['user_id'     => $user->id, 'flipbook_id' => $flipbook->id],
                ['prints_allowed' => 5, 'prints_used' => 0]
            );

            // 3) Marcar posesión en pivot flipbook_user
            $user->ownedFlipbooks()
                ->syncWithoutDetaching([
                    $flipbook->id => ['source' => 'manual']
                ]);

            // 4) Enviar notificación al usuario
            Mail::to($user->email)->send(
                new MagazineAssignedMail(
                    $user,
                    $isNewUser,
                    $tempPassword,
                    [
                        'flipbook_title'    => $flipbook->title,
                        'activation_key'    => $activation->key,
                        'flipbook_pc_path'  => asset("storage/{$flipbook->exe_pc_path}"),
                        'flipbook_usb_path' => asset("storage/{$flipbook->exe_usb_path}"),
                    ]
                )
            );
        });
    }



    public function removeMagazineFromUser(User $user, Flipbook $flipbook)
    {
        DB::transaction(function() use ($user, $flipbook) {
            // 1) Desvincular pivot
            $user->ownedFlipbooks()->detach($flipbook->id);

            // 2) (Opcional) Eliminar ActivationKey y permisos de impresión
            ActivationKey::where([
                ['user_id', $user->id],
                ['flipbook_id', $flipbook->id],
            ])->delete();

            PrintPermission::where([
                ['user_id', $user->id],
                ['flipbook_id', $flipbook->id],
            ])->delete();
        });

        return redirect()->back()
                        ->with('success', 'Revista desasignada correctamente.');
    }


}
