<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Session;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        // Autenticar al usuario
        $request->authenticate();

        // Regenerar la sesión para evitar problemas de seguridad
        $request->session()->regenerate();

        $user = Auth::user();
        // Cerrar la sesión anterior si existe
        if ($user->session_id) {
            Session::getHandler()->destroy($user->session_id);
        }
        // Actualizar el session_id en la base de datos
        $user->session_id = session()->getId();
        $user->save();

        // Verificar si el usuario es administrador
        if (auth()->user()->is_admin) {
            return redirect()->intended(route('admin.dashboard')); // Redirigir al dashboard del administrador
        }

        // Si no es administrador, redirigir al dashboard del usuario regular
        return redirect()->intended(route('dashboard'));
    }



    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            Auth::guard('web')->logout();
    
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    
        return redirect('/login')->with('status', 'Sesión cerrada correctamente.');
    }
}
