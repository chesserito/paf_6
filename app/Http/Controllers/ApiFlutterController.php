<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use App\Models\Flipbook;
use App\Models\Publication;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

class ApiFlutterController extends Controller
{
    /**
     * Endpoint de prueba
     */
    public function flutterTest(Request $request)
    {
        return response()->json(['message' => 'Prueba API Flutter exitosa'], 200);
    }

    /**
     * Login de usuarios
     */
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json(['message' => 'Credenciales incorrectas'], 401);
        }

        /** @var User $user */
        $user = Auth::user();
        $token = $user->createToken('authToken')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
            ],
            'subscription_status' => $user->hasActiveSubscription(),
        ]);
    }

    /**
     * Logout
     */
    public function logout(Request $request)
    {
        if ($request->user()) {
            $request->user()->tokens()->delete();
            return response()->json(['message' => 'Cierre de sesión exitoso']);
        }

        return response()->json(['message' => 'Error al cerrar sesión'], 401);
    }

    /**
     * Perfil del usuario
     */
    public function getUserProfile(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['message' => 'Usuario no autenticado'], 401);
        }

        return response()->json([
            'user' => [
                'name'  => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ]
        ]);
    }

    /**
     * Publicaciones suscritas
     */
    public function getUserSubscribedPublications(Request $request)
    {
        $user = $request->user();

        $publicationIds = $user->subscriptions()
            ->where('status', 'active')
            ->where('end_date', '>', now())
            ->with('subscriptionPlan')
            ->get()
            ->pluck('subscriptionPlan.publication_id')
            ->filter()
            ->unique();

        $publications = Publication::whereIn('id', $publicationIds)
            ->get()
            ->map(fn($pub) => [
                'id'   => $pub->id,
                'name' => $pub->name,
                'logo' => $pub->logo_path ? asset('storage/' . $pub->logo_path) : null,
            ]);

        return response()->json(['publications' => $publications]);
    }

    /**
     * Todas las publicaciones (para mostrar demos)
     */
    public function getAllPublications()
    {
        $publications = Publication::all()->map(fn($pub) => [
            'id'   => $pub->id,
            'name' => $pub->name,
            'logo' => $pub->logo_path ? asset('storage/' . $pub->logo_path) : null,
        ]);

        return response()->json(['publications' => $publications]);
    }

    /**
     * Flipbooks que el usuario posee (flipbook_user)
     */
    public function getUserFlipbooks(Request $request)
    {
        $user = $request->user();

        $flipbooks = $user->ownedFlipbooks()
            ->with('publication:id,name')
            ->orderBy('flipbook_user.created_at', 'desc')
            ->get()
            ->map(fn($flipbook) => [
                'id'          => $flipbook->id,
                'title'       => $flipbook->title,
                'description' => $flipbook->description,
                'cover_image' => $flipbook->cover_image 
                                    ? asset('storage/' . $flipbook->cover_image) 
                                    : null,
                'pdf_path'    => url("/api/flipbooks/{$flipbook->id}/encrypted"),
                'demo_path'   => $flipbook->demo_path 
                                    ? asset('storage/' . $flipbook->demo_path) 
                                    : null,
                'source'      => $flipbook->pivot->source,
                'publication' => $flipbook->publication?->name,
                'created_at'  => $flipbook->pivot->created_at?->format('d/m/Y'),
            ]);

        return response()->json(['flipbooks' => $flipbooks]);
    }

    /**
     * Flipbooks por publicación
     */
    public function getFlipbooksByPublication(Request $request, $publicationId)
    {
        $user = $request->user();

        $flipbooks = Flipbook::where('publication_id', $publicationId)
            ->latest()
            ->get()
            ->map(fn($flipbook) => [
                'id'          => $flipbook->id,
                'title'       => $flipbook->title,
                'description' => $flipbook->description,
                'cover_image' => $flipbook->cover_image 
                                    ? asset('storage/' . $flipbook->cover_image) 
                                    : null,
                'pdf_path'    => $this->userHasAccessToFlipbook($user, $flipbook)
                                    ? url("/api/flipbooks/{$flipbook->id}/encrypted")
                                    : ($flipbook->demo_path ? asset('storage/' . $flipbook->demo_path) : null),
                'access_type' => $this->userHasAccessToFlipbook($user, $flipbook) ? 'full' : 'demo',
            ]);

        return response()->json(['flipbooks' => $flipbooks]);
    }

    /**
     * Buscador de flipbooks
     */
    public function searchFlipbooks(Request $request)
    {
        $query = $request->input('query');
        $publicationId = $request->input('publication_id');
        $user = $request->user();

        $flipbooks = Flipbook::query()
            ->when($publicationId, fn($q) => $q->where('publication_id', $publicationId))
            ->where('description', 'like', "%{$query}%")
            ->latest()
            ->get()
            ->map(fn($flipbook) => [
                'id'          => $flipbook->id,
                'title'       => $flipbook->title,
                'description' => $flipbook->description,
                'cover_image' => $flipbook->cover_image 
                                    ? asset('storage/' . $flipbook->cover_image) 
                                    : null,
                'pdf_path'    => $this->userHasAccessToFlipbook($user, $flipbook)
                                    ? url("/api/flipbooks/{$flipbook->id}/encrypted")
                                    : ($flipbook->demo_path ? asset('storage/' . $flipbook->demo_path) : null),
                'access_type' => $this->userHasAccessToFlipbook($user, $flipbook) ? 'full' : 'demo',
            ]);

        return response()->json($flipbooks);
    }

    /**
     * Verifica acceso del usuario a un flipbook
     */
    private function userHasAccessToFlipbook($user, Flipbook $flipbook): bool
    {
        if ($user->is_admin) return true;
        if ($user->hasActiveSubscription()) return true;

        $hasPurchased = $user->orders()
            ->where('status', 'completed')
            ->whereHas('flipbooks', fn($q) => $q->where('flipbooks.id', $flipbook->id))
            ->exists();

        if ($hasPurchased) return true;

        $hasOwned = $user->ownedFlipbooks()
            ->where('flipbook_id', $flipbook->id)
            ->exists();

        return $hasOwned;
    }

    /**
     * Descarga segura de un flipbook completo
     */
    public function getEncryptedFlipbook(Request $request, $id)
    {
        try {
            $user = $request->user();
            $flipbook = Flipbook::findOrFail($id);

            if (! $this->userHasAccessToFlipbook($user, $flipbook)) {
                return response()->json(['error' => 'No tienes acceso a este flipbook.'], 403);
            }

            $filePath = storage_path('app/private/' . $flipbook->file_path);
            if (!file_exists($filePath)) {
                return response()->json(['error' => 'El archivo no existe.'], 404);
            }

            $encryptedPdf = Storage::disk('private')->get($flipbook->file_path);
            $decryptedPdf = openssl_decrypt(
                $encryptedPdf,
                'aes-256-cbc',
                hex2bin($flipbook->encryption_key),
                0,
                hex2bin($flipbook->iv)
            );

            if ($decryptedPdf === false) {
                throw new \Exception('Error al desencriptar el PDF.');
            }

            $fileName = basename($flipbook->file_path);

            return response()->stream(fn() => print($decryptedPdf), 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            ]);
        } catch (\Exception $e) {
            Log::error("Error en getEncryptedFlipbook: {$e->getMessage()}");
            return response()->json(['error' => 'No se pudo procesar el flipbook.'], 500);
        }
    }


    public function getUserOrdersFlutter(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Usuario no autenticado'], 401);
        }

        $orders = $user->orders()
            ->with(['flipbooks', 'subscriptionPlans'])
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($order) {
                $items = collect();

                // Flipbooks adquiridos
                $order->flipbooks->each(function ($flipbook) use ($items) {
                    $items->push([
                        'product_name' => $flipbook->title ?? 'Flipbook no disponible',
                        'quantity' => $flipbook->pivot->quantity ?? 1,
                    ]);
                });

                // Suscripciones adquiridas
                $order->subscriptionPlans->each(function ($plan) use ($items) {
                    $items->push([
                        'product_name' => $plan->name ?? 'Suscripción no disponible',
                        'quantity' => 1,
                    ]);
                });

                return [
                    'id' => $order->id,
                    'paypal_order_id' => $order->paypal_order_id ?? 'No disponible',
                    'date' => $order->created_at ? $order->created_at->format('d/m/Y') : null,
                    'items' => $items,
                    'total' => $order->total_paid ?? '0.00',
                ];
            });

        return response()->json(['orders' => $orders]);
    }


}
