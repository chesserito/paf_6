<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ApiFlutterController;

/*
|--------------------------------------------------------------------------
| Rutas públicas (sin autenticación Sanctum)
|--------------------------------------------------------------------------
*/

Route::post('/flutter-test', [ApiFlutterController::class, 'flutterTest']); 
// 🔹 Endpoint de prueba de conectividad para la app Flutter.

Route::post('/flutter-login', [ApiFlutterController::class, 'login']); 
// 🔹 Login de usuarios (devuelve JWT para usar con Sanctum).

/*
|--------------------------------------------------------------------------
| Rutas protegidas con Sanctum (requieren login)
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    // 🔹 Cerrar sesión
    Route::post('/flutter-logout', [ApiFlutterController::class, 'logout']);

    // 🔹 Perfil del usuario
    Route::get('/user-profile', [ApiFlutterController::class, 'getUserProfile']);

    // 🔹 Publicaciones a las que el usuario está suscrito
    Route::get('/flutter/publications', [ApiFlutterController::class, 'getUserSubscribedPublications']);

    // 🔹 Todas las publicaciones (para mostrar demos)
    Route::get('/flutter/all-publications', [ApiFlutterController::class, 'getAllPublications']);

    // 🔹 Flipbooks que el usuario posee (flipbook_user)
    Route::get('/flutter/my-flipbooks', [ApiFlutterController::class, 'getUserFlipbooks']);

    // 🔹 Flipbooks de una publicación
    Route::get('/flutter/flipbooks/publication/{publicationId}', [ApiFlutterController::class, 'getFlipbooksByPublication']);

    // 🔹 Búsqueda de flipbooks
    Route::get('/flutter/flipbooks/search', [ApiFlutterController::class, 'searchFlipbooks']);

    // 🔹 Acceso seguro a PDFs completos encriptados
    Route::get('/api/flipbooks/{id}/encrypted', [ApiFlutterController::class, 'getEncryptedFlipbook'])
        ->name('flipbooks.getEncryptedFlipbook');

    Route::get('/flutter/user-orders', [ApiFlutterController::class, 'getUserOrdersFlutter']);


});

/*
|--------------------------------------------------------------------------
| Rutas opcionales (si quieres servir página por página en vez de PDF completo)
|--------------------------------------------------------------------------
*/

Route::get('/flipbook/{id}/page/{page}/encrypted', [ApiFlutterController::class, 'getEncryptedFlipbookPage'])
    ->middleware('auth:sanctum');
// 🔹 Devuelve una sola página del PDF (modo seguro). 
// ⚠️ Solo si tu app Flutter implementa carga por página.
