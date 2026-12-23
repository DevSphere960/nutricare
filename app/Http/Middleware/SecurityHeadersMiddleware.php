<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // The Scramble UI loads its viewer from a CDN; JSON API responses need no CSP.
        if (! $request->is('docs/*') && ! $request->is('api/*')) {
            $response->headers->set('Content-Security-Policy', $this->csp($nonce));
        }

        $response->headers->remove('X-Powered-By');

        return $response;
    }

    private function csp(string $nonce): string
    {
        $connect = ["'self'"];
        $script = ["'self'", "'nonce-{$nonce}'"];
        $style = ["'self'", "'unsafe-inline'"]; // Vue :style bindings and transitions
        $img = ["'self'", 'data:', 'blob:'];

        $reverbHost = config('broadcasting.connections.reverb.options.host');
        if ($reverbHost) {
            $port = config('broadcasting.connections.reverb.options.port');
            $connect[] = "ws://{$reverbHost}:{$port}";
            $connect[] = "wss://{$reverbHost}:{$port}";
        }

        // Vite dev server (npm run dev)
        if (Vite::isRunningHot()) {
            $hot = rtrim(trim((string) file_get_contents(public_path('hot'))), '/');
            $ws = preg_replace('#^http#', 'ws', $hot);
            array_push($script, $hot);
            array_push($style, $hot);
            array_push($connect, $hot, $ws);
            $img[] = $hot;
        }

        return implode('; ', [
            "default-src 'self'",
            'script-src '.implode(' ', $script),
            'style-src '.implode(' ', $style),
            'img-src '.implode(' ', $img),
            "font-src 'self' data:",
            'connect-src '.implode(' ', $connect),
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}
