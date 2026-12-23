<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\EnsurePatientOwnership;
use App\Http\Middleware\EnsureRestaurantAccount;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Http\Middleware\SetMenuLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeadersMiddleware::class);

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'active' => EnsureAccountIsActive::class,
            'patient.owner' => EnsurePatientOwnership::class,
            'password.changed' => EnsurePasswordIsChanged::class,
            'restaurant.account' => EnsureRestaurantAccount::class,
            'menu.locale' => SetMenuLocale::class,
        ]);

        $middleware->encryptCookies(except: [SetMenuLocale::COOKIE]);

        // Patients on the QR menu sign in on the menu's own page (app credentials); staff use /login.
        $middleware->redirectGuestsTo(fn (Request $r) => $r->routeIs('qr-menu.*')
            ? route('qr-menu.login', array_filter(['menu' => $r->route('token')]))
            : route('login'));
        $middleware->redirectUsersTo(fn (Request $r) => route($r->user()->homeRoute()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
