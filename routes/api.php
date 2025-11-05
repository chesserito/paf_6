<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FlipbookController;
use App\Http\Controllers\PrintPermissionController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\ActivationController;
use App\Http\Controllers\UserDashboardController;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Auth\SsoController;
use App\Http\Controllers\Api\SubscriptionSyncController;


//compra en portal 2
Route::post('/subscriptions/sync', [SubscriptionSyncController::class, 'sync'])
    ->name('api.subscriptions.sync')
    ->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);



//Inicio desde portal 2
Route::post('/sso/token', [SsoController::class, 'token'])
    ->name('sso.token')
    ->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);

Route::post('/login', [AuthController::class, 'login']);

Route::post('/activar-flipbook/{flipbook_name}', [ActivationController::class, 'activateFlipbook'])
    ->name('flipbook.activate')
    ->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);

Route::middleware('auth:sanctum')->group(function () {
    // Ruta para obtener datos del usuario autenticado
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Ruta para obtener flipbooks comprados por el usuario
    Route::get('/user/{id}/flipbooks', [FlipbookController::class, 'getUserFlipbooks']);
    
    // Ruta para obtener flipbooks de suscripción del usuario
    Route::get('/user/{id}/subscription-flipbooks', [SubscriptionController::class, 'getSubscriptionFlipbooks']);
    
    // Ruta para registrar permisos de impresión
    Route::post('/print-permissions/register-print', [PrintPermissionController::class, 'registerPrint']);
    
    // Ruta para imprimir un flipbook encriptado
    Route::get('/flipbooks/{id}/print', [FlipbookController::class, 'serveDecryptedFlipbookForPrint']);


    // Ruta para registrar impresión de suscripción de un flipbook
    Route::post('/print-permissions/register-subscription-print', [PrintPermissionController::class, 'registerSubscriptionPrint']);

    Route::get('/user/{id}/all-flipbooks', [UserDashboardController::class, 'getAllUserFlipbooks']);

});


Route::get('/version', function () {
    Log::debug('📦 Versión de aplicación solicitada desde ImpresoraPAF');
    return response()->json([
        'version' => '1.3.0',
        'url'     => 'https://revistapaf.com/storage/downloads/ImpresoraPAF_v1.3.exe'
    ]);
});





