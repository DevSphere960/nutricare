<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('role:admin') or 'role:admin,nutritionist'.
 * Web requests from the wrong role are redirected to their own home; API requests get 403.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            if ($user && ! $request->expectsJson() && ! $request->is('api/*')) {
                return redirect()->route($user->homeRoute());
            }

            abort(403, 'This area is not available for your account type.');
        }

        // API tokens must also carry the matching ability (defence in depth).
        if ($request->is('api/*') && $user->currentAccessToken() && method_exists($user->currentAccessToken(), 'can')) {
            if (! collect($roles)->contains(fn ($r) => $user->tokenCan("role:{$r}"))) {
                abort(403, 'Token scope does not allow this resource.');
            }
        }

        return $next($request);
    }
}
