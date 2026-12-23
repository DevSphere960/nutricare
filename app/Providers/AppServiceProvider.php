<?php

namespace App\Providers;

use App\Models\User;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Spatie\Translatable\Facades\Translatable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Menu content is entered in Turkish first (mandatory under TGK); English falls back to it.
        Translatable::fallback(fallbackLocale: 'tr', fallbackAny: true);

        $this->configureRateLimiting();
        $this->configureApiDocs();
    }

    private function configureRateLimiting(): void
    {
        // 5 attempts per minute per e-mail + IP, and 20 per minute per IP overall.
        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(5)->by(Str::lower((string) $r->input('email')).'|'.$r->ip())
                ->response(fn () => $this->tooMany($r, 'Too many login attempts. Please wait a minute and try again.')),
            Limit::perMinute(20)->by('login-ip|'.$r->ip()),
        ]);

        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(120)->by($r->user()?->id ?: $r->ip()));

        RateLimiter::for('chat-messages', fn (Request $r) => [
            Limit::perMinute(20)->by('chat|'.($r->user()?->id ?: $r->ip())),
            Limit::perDay(1000)->by('chat-day|'.($r->user()?->id ?: $r->ip())),
        ]);

        RateLimiter::for('menu-public', fn (Request $r) => Limit::perMinute(60)->by('menu|'.$r->ip()));

        RateLimiter::for('push', fn (Request $r) => [
            Limit::perMinute(10)->by('push|'.$r->user()?->id),
            Limit::perDay(200)->by('push-day|'.$r->user()?->id),
        ]);
    }

    private function tooMany(Request $r, string $message)
    {
        return $r->expectsJson() || $r->is('api/*')
            ? response()->json(['message' => $message], 429)
            : back()->withErrors(['email' => $message])->withInput($r->only('email'));
    }

    private function configureApiDocs(): void
    {
        Gate::define('viewApiDocs', fn (?User $user = null) => $this->app->environment('local') || $user?->isAdmin() || $user?->isNutritionist());

        Scramble::configure()
            ->routes(fn (Route $route) => Str::startsWith($route->uri, 'api/v1'))
            ->withDocumentTransformers(function (OpenApi $openApi) {
                $openApi->secure(
                    SecurityScheme::http('bearer')
                        ->as('patientToken')
                        ->setDescription('The `token` returned by `POST /auth/login`. Send it as `Authorization: Bearer <token>`.')
                );

                foreach ($openApi->servers as $server) {
                    $server->setDescription($this->app->environment('production') ? 'Production' : 'This server ('.$this->app->environment().')');
                }
            });
    }
}
