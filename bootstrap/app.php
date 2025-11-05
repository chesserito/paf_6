<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Inertia\Inertia;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php', // Incluye las rutas de API
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Middleware para solicitudes web

        /*  ───── GRUPO WEB ───── */
        $middleware->web(

            // 👇  Mueve DetectPublication al inicio
            prepend: [
                \App\Http\Middleware\DetectPublication::class,
            ],

            append: [
                // Lo demás después:
                \App\Http\Middleware\HandleInertiaRequests::class,
                \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,

                // CORS sólo si de veras lo necesitas en WEB
                \App\Http\Middleware\HandleCors::class,

                // ‼  Estos dos **ya** existen en el grupo por defecto;
                //     no los repitas a menos que tengas una versión personalizada.
                // \App\Http\Middleware\VerifyCsrfToken::class,
                // \App\Http\Middleware\CheckSingleSession::class,
            ],
        );

        /*  ───── GRUPO API ───── */
        $middleware->api(append: [
            \App\Http\Middleware\HandleCors::class,
        ]);

        // Excluir middleware de autenticación en heactivate.php
        $middleware->alias([
            'log.requests' => \App\Http\Middleware\LogRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Manejo de excepciones para evitar redirecciones forzadas
        $exceptions->renderable(function (\Illuminate\Auth\AuthenticationException $e, $request) {
            if ($request->inertia()) {
                // Redirigir a la página de login usando Inertia
                return Inertia::location(route('login'));
            }
            return redirect()->route('login'); // Redirección normal para solicitudes no Inertia
        });

        $exceptions->renderable(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, $request) {
            if ($request->inertia()) {
                // Redirigir a una página de error 404 usando Inertia
                return Inertia::location(route('404'));
            }
            return redirect()->route('404'); // Redirección normal para solicitudes no Inertia
        });

        // Manejar errores HTTP genéricos
        $exceptions->renderable(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) {
            if ($request->inertia()) {
                // Redirigir a una página de error genérico usando Inertia
                return Inertia::location(route('error', ['code' => $e->getStatusCode()]));
            }
            return redirect()->route('error', ['code' => $e->getStatusCode()]); // Redirección normal para solicitudes no Inertia
        });
    })
    ->create();
