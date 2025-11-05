<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PrintPermission;
use App\Models\Flipbook;
use Illuminate\Support\Facades\Auth;

class PrintPermissionController extends Controller
{
    /**
     * Devuelve para el usuario autenticado todos los flipbooks que posee
     * (compra, suscripción o asignación manual) junto con sus permisos de impresión.
     */
    public function getUserPrintPermissions(Request $request)
    {
        $user = Auth::user();

        $flipbooks = $user->ownedFlipbooks()
                          ->with('printPermission') // hasOne en Flipbook
                          ->get();

        if ($flipbooks->isEmpty()) {
            return response()->json(['error' => 'No tienes revistas asignadas'], 403);
        }

        // Política:
        // - purchase/manual => 1
        // - subscription + PLUS => 5
        // - subscription básica => 0
        $payload = $flipbooks->map(function ($fb) use ($user) {
            $perm = $fb->printPermission;

            $source = $fb->pivot->source;
            $baseAllowed = 0;

            if (in_array($source, ['manual', 'purchase'])) {
                $baseAllowed = 1;
            } elseif ($source === 'subscription') {
                $baseAllowed = $user->hasActiveSubscriptionWithPrint() ? 5 : 0;
            }

            return [
                'flipbook_id'    => $fb->id,
                'title'          => $fb->title,
                'prints_allowed' => $perm ? $perm->prints_allowed : $baseAllowed,
                'prints_used'    => $perm ? $perm->prints_used    : 0,
                'source'         => $source,
            ];
        });

        return response()->json($payload);
    }

    /**
     * Comprueba si el usuario puede imprimir un flipbook concreto.
     * Usa ownedFlipbooks() para validar posesión.
     */
    public function checkPrintPermission(Request $request, $flipbookId)
    {
        $user = Auth::user();

        // 1) Obtener el flipbook "owned" con su pivot
        $owned = $user->ownedFlipbooks()
                      ->wherePivot('flipbook_id', $flipbookId)
                      ->first();

        if (! $owned) {
            return response()->json([
                'can_print' => false,
                'error'     => 'No tienes acceso a este flipbook'
            ], 403);
        }

        $source = $owned->pivot->source;

        // 2) Determinar cupo inicial por política
        //    - purchase/manual => 1
        //    - subscription (PLUS) => 5
        //    - subscription (básica) => 0 (rechazar)
        if ($source === 'subscription' && ! $user->hasActiveSubscriptionWithPrint()) {
            return response()->json([
                'can_print' => false,
                'error'     => 'Tu plan no permite impresión'
            ], 403);
        }

        $initialAllowed = in_array($source, ['manual', 'purchase']) ? 1 : 5;

        // 3) Crear o recuperar permiso acorde
        $permission = PrintPermission::firstOrCreate(
            ['user_id' => $user->id, 'flipbook_id' => $flipbookId],
            ['prints_allowed' => $initialAllowed, 'prints_used' => 0]
        );

        // Si el permiso existe con menos cupo del que dicta la política actual (ej. sube a PLUS), escalar
        if ($permission->prints_allowed < $initialAllowed) {
            $permission->update(['prints_allowed' => $initialAllowed]);
        }

        // 4) Crédito restante
        if ($permission->prints_used >= $permission->prints_allowed) {
            return response()->json([
                'can_print' => false,
                'error'     => 'Ya agotaste tus impresiones'
            ], 403);
        }

        // 5) OK
        return response()->json([
            'can_print'        => true,
            'prints_remaining' => $permission->prints_allowed - $permission->prints_used,
        ]);
    }

    // Registrar una impresión (uso manual o desde UI)
    public function registerPrint(Request $request)
    {
        $user = Auth::user();
        $flipbookId = $request->input('flipbook_id');

        $owned = $user->ownedFlipbooks()->where('flipbook_id', $flipbookId)->first();
        if (! $owned) {
            return response()->json(['error' => 'No tienes acceso a este flipbook'], 403);
        }

        $source = $owned->pivot->source;

        // Si es por suscripción, exige PLUS; si es compra/manual, no lo exijas
        if ($source === 'subscription' && ! $user->hasActiveSubscriptionWithPrint()) {
            return response()->json(['error' => 'Tu plan no permite impresión'], 403);
        }

        $permission = PrintPermission::firstWhere([
            'user_id'     => $user->id,
            'flipbook_id' => $flipbookId,
        ]);

        // Si no existe aún, crearlo conforme a la fuente
        if (! $permission) {
            $printsAllowed = ($source === 'subscription') ? 5 : 1;
            $permission = PrintPermission::create([
                'user_id'        => $user->id,
                'flipbook_id'    => $flipbookId,
                'prints_allowed' => $printsAllowed,
                'prints_used'    => 0,
            ]);
        }

        if ($permission->prints_used < $permission->prints_allowed) {
            $permission->increment('prints_used');
            return response()->json([
                'success'          => true,
                'prints_remaining' => $permission->prints_allowed - $permission->prints_used,
            ]);
        }

        return response()->json(['success' => false, 'error' => 'No tienes impresiones disponibles'], 403);
    }

    // Registrar una impresión derivada de suscripción (auto-create permiso)
    public function registerSubscriptionPrint(Request $request)
    {
        $user = Auth::user();
        $flipbookId = $request->input('flipbook_id');

        // Verificar permiso de plan (PLUS)
        if (! $user->hasActiveSubscriptionWithPrint()) {
            return response()->json(['error' => 'Tu plan no permite impresión'], 403);
        }

        // Crear permiso inicial si no existe (5 impresiones)
        $permission = PrintPermission::firstOrCreate(
            ['user_id' => $user->id, 'flipbook_id' => $flipbookId],
            ['prints_allowed' => 5, 'prints_used' => 0]
        );

        if ($permission->prints_used >= $permission->prints_allowed) {
            return response()->json(['error' => 'Ya agotaste tus impresiones para este flipbook'], 403);
        }

        $permission->increment('prints_used');

        return response()->json([
            'success'          => true,
            'prints_remaining' => $permission->prints_allowed - $permission->prints_used,
        ]);
    }

    /**
     * Otorga permisos iniciales de impresión al usuario al suscribirse a un plan PLUS.
     * Solo se aplica a la revista más reciente de la publicación correspondiente.
     */
    public function grantInitialPrints(\App\Models\Subscription $subscription)
    {
        $user = $subscription->user;

        // Validar que el plan permita impresión (PLUS)
        if (! $subscription->subscriptionPlan->allowsPrint()) {
            return;
        }

        $latestFlipbook = \App\Models\Flipbook::where('publication_id', $subscription->subscriptionPlan->publication_id)
            ->whereNotNull('file_path')  // solo producción
            ->latest('created_at')
            ->first();

        if (! $latestFlipbook) return;

        \App\Models\PrintPermission::firstOrCreate(
            ['user_id' => $user->id, 'flipbook_id' => $latestFlipbook->id],
            ['prints_allowed' => 5, 'prints_used' => 0]
        );
    }
}
