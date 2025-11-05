<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;


class AuthController extends Controller
{

    public function login(Request $request)
    {
  //      Log::info('Solicitud de inicio de sesión recibida:', [
    //        'email' => $request->input('email'),
      //      'csrf_token' => $request->header('X-XSRF-TOKEN')
        //]);
    
        // Validación de credenciales
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);
    
        if (Auth::attempt($credentials)) {
            $user = Auth::user();
            $token = $user->createToken('api-token')->plainTextToken;
    
         //   Log::info('Inicio de sesión exitoso', [
          //      'user_id' => $user->id,
           //     'token' => $token
            //]);
    
            return response()->json([
                'token' => $token,
                'user' => $user,
            ]);
        }
    
   //     Log::error('Credenciales inválidas', [
    //        'email' => $request->input('email')
     //   ]);
        return response()->json(['message' => 'Credenciales inválidas'], 401);
    }
    
    

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Token eliminado correctamente'], 200);
    }
}
