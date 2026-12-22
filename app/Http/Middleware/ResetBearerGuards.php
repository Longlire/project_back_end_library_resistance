<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResetBearerGuards
{
    /**
     * Ensure a Bearer token request is authenticated against the current request,
     * not a cached guard user from a previous request in long-running processes/tests.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->bearerToken()) {
            Auth::forgetGuards();
        }

        return $next($request);
    }
}
