<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class HandleInertiaMethod
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->header('X-Inertia')) {
            if ($method = $request->header('X-Inertia-Method')) {
                $request->setMethod($method);
            }
        }

        return $next($request);
    }
}
