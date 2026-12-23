<?php

namespace App\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ProtectApiResponses
{
    public function handle(Request $request, Closure $next): Response
    {
        return self::apply($request, $next($request));
    }

    public static function apply(Request $request, Response $response): Response
    {
        if (!$request->is('api', 'api/*', 'sanctum/csrf-cookie')) {
            return $response;
        }

        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'no-referrer');

        // The only public cache exception is the existing published catalog
        // image endpoint. It must still revalidate publication on every reuse.
        $publicImage = $request->isMethodSafe()
            && $request->routeIs('api.v1.catalog.media.show')
            && in_array($response->getStatusCode(), [200, 206, 304], true)
            && $headers->hasCacheControlDirective('public')
            && !$headers->hasCacheControlDirective('private')
            && !$headers->hasCacheControlDirective('no-store')
            && ($response->getStatusCode() === 304
                || strtolower((string) $headers->get('Content-Type')) === 'image/webp');

        if ($publicImage) {
            $headers->set('Cache-Control', 'public, no-cache, must-revalidate');
            return $response;
        }

        // Includes authentication, user and tenant data, private downloads,
        // throttling, errors and preflight. Never change status or response body.
        $headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        $headers->set('Pragma', 'no-cache');
        $headers->set('Expires', '0');

        return $response;
    }
}
