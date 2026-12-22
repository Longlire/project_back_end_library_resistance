<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    /**
     * Block inactive or suspended accounts from accessing protected routes.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->statut !== 'actif') {
            return response()->json([
                'message' => 'Votre compte est inactif ou suspendu. Contactez l’administrateur.',
            ], 403);
        }

        return $next($request);
    }
}
