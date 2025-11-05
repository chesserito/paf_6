<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class ForcePasswordUpdate
{
    public function handle($request, Closure $next)
    {
        if (Auth::check() && Auth::user()->password_changed === 0) {
            return redirect()->route('password.update');
        }
        return $next($request);
    }
}
