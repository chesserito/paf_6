<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(Request $request): RedirectResponse
    {
        // Valida los campos necesarios
        $request->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|max:255',
        ]);
        
        $request->user()->fill([
            'name'  => $request->input('name'),
            'email' => $request->input('email'),
        ]);
    
        if ($request->user()->isDirty('email')) {
            // Mantener la verificación del email si ya estaba verificado antes
            if (!$request->user()->email_verified_at) {
                $request->user()->email_verified_at = now();
            }
        
            // Mantener password_changed como estaba antes
            $request->user()->password_changed = $request->user()->password_changed;
        }
        
    
        $request->user()->save();
    
        return Redirect::to('/profile');

    }
    

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }


    public function updatePassword(Request $request): RedirectResponse
    {
        // Validar la contraseña actual y la nueva contraseña
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        // Actualizar la contraseña del usuario autenticado
        $user = $request->user();
        $user->password = bcrypt($request->password);
        $user->save();

        return Redirect::to('/profile')->with('status', 'Contraseña actualizada correctamente.');
    }

}
