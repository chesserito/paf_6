<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckAppVersion
{
    public function handle(Request $request, Closure $next)
    {
        $clientVersion = $request->header('X-App-Version');

        // Si falta la cabecera o es menor que la requerida ⇒ 426 Upgrade Required
        if (!$clientVersion ||
            version_compare($clientVersion, config('app_version.latest'), '<'))
        {
            return response()->json([
                'error'   => 'Versión obsoleta. Descarga la nueva desde el enlace proporcionado.',
                'latest'  => config('app_version.latest'),
                'url'     => route('download.latest-exe'), // tu ruta de descarga
            ], 426); // 426 Upgrade Required
        }

        return $next($request);
    }
}