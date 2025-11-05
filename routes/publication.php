<?php

use App\Http\Controllers\Publications\FrontController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------
|  Rutas públicas ligadas a una publicación
|  (el middleware “detect.publication” ya viene del grupo padre)
|--------------------------------------------------------------
*/

Route::get('/',            [FrontController::class,'home'       ])->name('publication.home');
Route::get('/tienda',      [FrontController::class,'store'      ])->name('publication.store');
Route::get('/categorias',  [FrontController::class,'categories' ])->name('publication.categories');

// Ejemplos adicionales
Route::post('/suscribir',  [\App\Http\Controllers\SubscriptionController::class,'store'])
    ->name('publication.subscribe');


    