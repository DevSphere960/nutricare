<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Language of the customer-facing QR menu: ?lang= (remembered in a cookie), then the
 * cookie, then the browser's preference between Turkish and English. Turkish is the default.
 */
class SetMenuLocale
{
    public const COOKIE = 'nc_menu_lang';

    public function handle(Request $request, Closure $next): Response
    {
        $locales = config('menu.locales');
        $chosen = $request->query('lang');

        if (is_string($chosen) && in_array($chosen, $locales, true)) {
            Cookie::queue(self::COOKIE, $chosen, 60 * 24 * 365);
            $locale = $chosen;
        } else {
            $cookie = $request->cookie(self::COOKIE);
            $locale = in_array($cookie, $locales, true) ? $cookie : ($request->getPreferredLanguage(['tr', 'en']) ?? 'tr');
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
