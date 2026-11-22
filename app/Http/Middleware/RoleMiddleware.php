<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RBAC : Route::middleware('role:admin,directeur')
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->actif) {
            return redirect()->route('login');
        }

        if (! empty($roles) && ! $user->hasRole(...$roles)) {
            abort(403, 'Accès refusé : votre rôle ne permet pas d\'accéder à cette page.');
        }

        return $next($request);
    }
}
