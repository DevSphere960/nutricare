<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Forces the first-login password rotation for admin- / nutritionist-created accounts. */
class EnsurePasswordIsChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->must_change_password) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'You must change your temporary password before continuing.',
                    'code' => 'password_change_required',
                ], 423);
            }

            return redirect()->route('password.change');
        }

        return $next($request);
    }
}
