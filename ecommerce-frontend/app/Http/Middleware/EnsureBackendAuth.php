<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureBackendAuth
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->session()->has('backend_token')) {
            return redirect()->route('login.show');
        }
        return $next($request);
    }
}
