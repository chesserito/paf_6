<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;

class GoogleController extends Controller
{
    /**
     * Inicia el flujo OAuth con Google.
     * Si viene ?return_to=..., se guarda para SSO hacia el Portal 2.
     */
    public function redirect()
    {
        // Guardar return_to de forma segura (opcional SSO)
        if (request()->has('return_to')) {
            $returnTo = request('return_to');
            if ($this->isAllowedReturnTo($returnTo)) {
                session(['sso_return_to' => $returnTo]);
            }
        }

        // Redirección a Google (si tienes problemas de "Invalid state" en dev, añade ->stateless())
        return Socialite::driver('google')->redirect();
    }

    /**
     * Callback de Google: crea/actualiza usuario, marca verificación y hace login.
     * Si se guardó return_to y SSO está habilitado, emite un code y redirige a Portal 2.
     */
    public function callback()
    {
        try {
            // En dev, si hay proxys/túneles, puedes usar ->stateless()
            $googleUser = Socialite::driver('google')->user();

            $email = $googleUser->getEmail();
            $gid   = $googleUser->getId();

            // 1) Buscar por google_id
            $user = $gid ? User::where('google_id', $gid)->first() : null;

            // 2) Si no, buscar por email (primera vinculación con Google)
            if (!$user && $email) {
                $user = User::where('email', $email)->first();
            }

            if ($user) {
                // Actualiza campos de Google y asegura verificación de correo
                $user->forceFill([
                    'google_id'         => $gid,
                    'google_avatar'     => $googleUser->getAvatar(),
                    'email_verified_at' => $user->email_verified_at ?: now(),
                ])->save();
            } else {
                // Crear usuario nuevo (marcado como verificado)
                $user = User::create([
                    'name'              => $googleUser->getName() ?: ($email ? Str::before($email, '@') : 'Usuario'),
                    'email'             => $email,
                    'password'          => bcrypt(Str::random(40)), // no se usa
                    'google_id'         => $gid,
                    'google_avatar'     => $googleUser->getAvatar(),
                    'email_verified_at' => now(),
                ]);
            }

            // 3) Login con el guard por defecto (web)
            Auth::login($user, remember: true);
            Log::info('Login con Google OK', ['user_id' => $user->id]);

            // 4) SSO opcional hacia Portal 2 si veníamos con return_to
            if ($returnTo = session()->pull('sso_return_to')) {
                if (config('sso.emit_code', env('SSO_EMIT_CODE', false))) {
                    $code = Str::random(64);
                    // Guarda datos mínimos (el endpoint /sso/token podrá resolver entitlements con user_id)
                    Cache::put("sso:code:$code", [
                        'user_id' => $user->id,
                    ], now()->addSeconds(90));

                    return redirect()->away($returnTo . (str_contains($returnTo, '?') ? '&' : '?') . 'code=' . $code);
                }

                // Si no emites code (SSO desactivado), solo redirige
                return redirect()->away($returnTo);
            }

            // 5) Flujo normal dentro del Portal 1
            return redirect()->intended(route('dashboard'));
        } catch (\Throwable $e) {
            Log::error('Error login Google', ['ex' => $e->getMessage()]);
            return redirect()->route('login')->with('error', 'No se pudo iniciar sesión con Google.');
        }
    }

    /**
     * Valida que el return_to apunte a un host permitido (evita open redirect).
     * Configura hosts permitidos en SSO_ALLOWED_HOSTS (CSV) o en config('sso.allowed_hosts').
     */
    private function isAllowedReturnTo(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (!$host) return false;

        $allowed = config('sso.allowed_hosts', []);
        if (empty($allowed)) {
            $csv = env('SSO_ALLOWED_HOSTS', 'portaldeactualizacionfiscal.com,portaldeactualizacionfiscal.test,localhost,127.0.0.1');
            $allowed = array_filter(array_map('trim', explode(',', $csv)));
        }

        // Coincidencia exacta de host o subdominio permitido
        foreach ($allowed as $ok) {
            if ($host === $ok || str_ends_with($host, '.'.$ok)) {
                return true;
            }
        }
        return false;
    }
}
