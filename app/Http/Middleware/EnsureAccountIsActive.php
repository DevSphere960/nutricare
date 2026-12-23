<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks suspended accounts immediately: web sessions are ended and API tokens revoked.
 * A patient is also blocked when their assigned nutritionist is suspended.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        $blocked = ! $user->isActive();
        if (! $blocked && $user->isPatient()) {
            $nutritionist = $user->patientProfile?->nutritionist;
            $blocked = ! $nutritionist || ! $nutritionist->isActive();
        }

        if (! $blocked) {
            return $next($request);
        }

        if ($request->is('api/*') || $request->expectsJson()) {
            $user->currentAccessToken()?->delete();

            return response()->json(['message' => 'Your account is suspended. Please contact your clinic.', 'code' => 'account_suspended'], 403);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // A patient on the web QR menu stays on the (public) menu they were looking at.
        if ($user->isPatient() && is_string($request->route('token'))) {
            return redirect()->route('qr-menu.show', $request->route('token'))->with('error', __('menu.suspended'));
        }

        return redirect()->route('login')->withErrors(['email' => 'Your account is suspended. Please contact an administrator.']);
    }
}
