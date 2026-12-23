<?php

namespace App\Http\Middleware;

use App\Models\Restaurant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tenant guard for /restaurant/*: the restaurant is always the one owned by the signed-in
 * account, never one named in the request. Controllers read it from the request attributes.
 * Also applies the account's dashboard language (Turkish by default).
 */
class EnsureRestaurantAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $restaurant = $user?->isRestaurant() ? $user->restaurant : null;

        abort_unless($restaurant instanceof Restaurant, 404);

        $request->attributes->set('restaurant', $restaurant);
        app()->setLocale(in_array($user->locale, config('menu.locales'), true) ? $user->locale : 'tr');

        return $next($request);
    }
}
