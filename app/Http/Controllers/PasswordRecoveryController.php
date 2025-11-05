<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\PasswordToken;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use App\Mail\RecoveryCodeMail;
use Illuminate\Support\Facades\Hash;

class PasswordRecoveryController extends Controller
{
    /**
     * Envía el código de recuperación al correo del usuario.
     */
    public function sendRecoveryCode(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email'
            ]);
    
            $user = User::where('email', $request->email)->first();
            if (!$user) {
                return response()->json(['error' => 'Usuario no encontrado'], 404);
            }
    
            $token = strtoupper(Str::random(6));
            $expiresAt = Carbon::now()->addMinutes(10);
    
            PasswordToken::where('user_id', $user->id)->delete();
    
            PasswordToken::create([
                'user_id'    => $user->id,
                'token'      => $token,
                'expires_at' => $expiresAt,
            ]);
    
            Mail::to($user->email)->send(new RecoveryCodeMail($token));
    
            return response()->json(['message' => 'Se ha enviado un código a tu correo. Ingrésalo cuando lo recibas'], 200);
        } catch (\Exception $e) {
            //Log::error('Error en sendRecoveryCode: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json(['error' => 'Ocurrió un error al procesar la solicitud.'], 500);
        }
    }
    

    /**
     * Verifica el código ingresado.
     */
    public function verify(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code'  => 'required|string'
        ]);

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response()->json(['error' => 'Usuario no encontrado, escribe el correo con el que registraste tu cuenta'], 404);
        }

        $tokenRecord = PasswordToken::where('user_id', $user->id)
            ->where('token', $request->code)
            ->where('expires_at', '>', Carbon::now())
            ->first();

        if (!$tokenRecord) {
            return response()->json(['error' => 'Código inválido o expirado, intente de nuevo'], 400);
        }

        return response()->json(['message' => 'Código válido, ahora escribe tu nueva contraseña'], 200);
    }

    /**
     * Actualiza la contraseña del usuario y elimina el token.
     */
    public function update(Request $request)
    {
        $request->validate([
            'email'       => 'required|email',
            'newPassword' => 'required|string|min:6'
        ]);

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response()->json(['error' => 'Usuario no encontrado'], 404);
        }

        // Verifica que exista un token válido (esto asegura que se inició un proceso de recuperación)
        $tokenRecord = PasswordToken::where('user_id', $user->id)
            ->where('expires_at', '>', Carbon::now())
            ->first();

        if (!$tokenRecord) {
            return response()->json(['error' => 'No hay un proceso de recuperación iniciado o el código ha expirado'], 400);
        }

        // Actualiza la contraseña del usuario
        $user->password = Hash::make($request->newPassword);
        $user->save();

        // Elimina el token de recuperación
        $tokenRecord->delete();

        return response()->json(['message' => 'Contraseña actualizada correctamente'], 200);
    }
}
