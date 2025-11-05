<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;
use App\Models\User;

class SsoController extends Controller
{
    /**
     * Intercambia un "code" (emitido previamente al autenticar en P1) por un payload SSO.
     * Seguridad:
     *  - Basic Auth app→app (client_id/client_secret)
     *  - Code de un solo uso (se elimina con Cache::pull)
     * Respuesta:
     *  {
     *    "user": { "id", "name", "email", "is_admin" },
     *    "entitlements": { ... },
     *    "iat": 1690000000,
     *    "exp": 1690000300
     *  }
     */
    public function token(Request $request): JsonResponse
    {
        // 1) Validación de cliente (Basic Auth)
        [$clientId, $clientSecret] = $this->parseBasicAuth($request);
        if (!$this->validClient($clientId, $clientSecret)) {
            return response()->json(['error' => 'invalid_client'], 401);
        }

        // 2) Code requerido
        $code = (string) $request->input('code', '');
        if ($code === '') {
            return response()->json(['error' => 'invalid_request', 'message' => 'missing_code'], 400);
        }

        // 3) Recupera y consume el code de 1 solo uso
        $payload = Cache::pull("sso:code:$code");
        if (!$payload || !isset($payload['user_id'])) {
            return response()->json(['error' => 'invalid_code'], 400);
        }

        // 4) Usuario autentificado en P1
        $user = User::find($payload['user_id']);
            // 👇 Loguea lo que vas a enviar
            \Log::info('[P1][SSO] token payload', [
                'user_id'   => $user?->id,
                'is_admin'  => (bool)($user->is_admin ?? false),
                'email'     => $user?->email,
            ]);
        if (!$user) {
            return response()->json(['error' => 'user_not_found'], 404);
        }

        // 5) Entitlements (ajusta según tu negocio real)
        $entitlements = $this->buildEntitlementsFor($user);

        // 6) Respuesta con timestamps
        $iat = Carbon::now();
        $exp = $iat->copy()->addMinutes(5);

        return response()->json([
            'user' => [
                'id'       => $user->id,
                'name'     => $user->name,
                'email'    => $user->email,
                'is_admin' => (bool) ($user->is_admin ?? false), // 👈 clave para P2
            ],
            'entitlements' => $entitlements,
            'iat' => $iat->timestamp,
            'exp' => $exp->timestamp,
        ], 200);
    }

    /**
     * Valida el par client_id / client_secret contra tu configuración.
     */
    private function validClient(?string $id, ?string $secret): bool
    {
        $cfgId     = config('sso.client_id', env('SSO_CLIENT_ID'));
        $cfgSecret = config('sso.client_secret', env('SSO_CLIENT_SECRET'));

        if (!$id || !$secret || !$cfgId || !$cfgSecret) {
            return false;
        }

        // hash_equals para evitar timing attacks
        return hash_equals($cfgId, $id) && hash_equals($cfgSecret, $secret);
    }

    /**
     * Extrae Basic Auth desde el Request. Soporta Authorization header y variables del servidor.
     * Devuelve [client_id, client_secret] o [null, null].
     */
    private function parseBasicAuth(Request $request): array
    {
        // Prioriza Authorization header
        $auth = $request->header('Authorization');
        if ($auth && str_starts_with($auth, 'Basic ')) {
            $decoded = base64_decode(substr($auth, 6), true) ?: '';
            if (str_contains($decoded, ':')) {
                [$id, $secret] = explode(':', $decoded, 2);
                return [trim($id), trim($secret)];
            }
        }

        // Fallback a PHP_AUTH_USER / PHP_AUTH_PW si el servidor los expone
        $id = $request->getUser();
        $pw = $request->getPassword();
        if ($id || $pw) {
            return [$id ?: null, $pw ?: null];
        }

        return [null, null];
    }

    /**
     * Calcula privilegios para P2. Ajusta a tu modelo real de suscripciones/roles.
     * Ejemplo: acceso total si es admin; si no, según suscripción activa.
     */
    private function buildEntitlementsFor(User $user): array
    {
        $isAdmin = (bool) ($user->is_admin ?? false);

        $hasActiveSubscription = false;
        try {
            // Si tienes relación: $user->subscription()->latestOfMany()->first()
            if (method_exists($user, 'subscription')) {
                $sub = $user->subscription()->first();
                if ($sub) {
                    if (method_exists($sub, 'isActive')) {
                        $hasActiveSubscription = $sub->isActive();
                    } elseif (isset($sub->status, $sub->end_date)) {
                        $hasActiveSubscription = $sub->status === 'active'
                            && Carbon::parse($sub->end_date)->isFuture();
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('[SSO] No se pudo evaluar suscripción', ['user_id' => $user->id, 'ex' => $e->getMessage()]);
        }

        // Lógica ejemplo (ajusta a tu portal):
        $portal2Access = $isAdmin || $hasActiveSubscription;

        return [
            'portal2_access' => $portal2Access,
            'pdf_export'     => $isAdmin || $hasActiveSubscription,
            'videos'         => $isAdmin || $hasActiveSubscription,
            'admin'          => $isAdmin,
        ];
    }
}
