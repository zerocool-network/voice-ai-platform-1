<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(self), microphone=(self)');
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());

        return $response;
    }

    private function contentSecurityPolicy(): string
    {
        $vite = $this->viteDevServerSources();

        return "default-src 'self'; "
            ."script-src 'self' 'unsafe-inline' 'unsafe-eval'{$vite}; "
            ."style-src 'self' 'unsafe-inline' https://fonts.googleapis.com{$vite}; "
            ."img-src 'self' data: https:{$vite}; "
            ."font-src 'self' data: https://fonts.gstatic.com{$vite}; "
            ."connect-src 'self' https: wss:{$this->viteDevServerSources(withWebSocket: true)}; "
            ."media-src 'self' https:;";
    }

    /**
     * The Vite dev server runs on another port, so 'self' blocks it and the page renders blank.
     * Only the local environment opens it: a leftover hot file must not loosen production.
     */
    private function viteDevServerSources(bool $withWebSocket = false): string
    {
        if (! app()->isLocal() || ! Vite::isRunningHot()) {
            return '';
        }

        $origin = trim((string) file_get_contents(Vite::hotFile()));

        if (preg_match('~^https?://(?:[a-z0-9.-]+|\[[0-9a-f:]+\])(?::\d+)?$~i', $origin) !== 1) {
            return '';
        }

        return $withWebSocket
            ? " {$origin} ".preg_replace('~^http~i', 'ws', $origin)
            : " {$origin}";
    }
}
