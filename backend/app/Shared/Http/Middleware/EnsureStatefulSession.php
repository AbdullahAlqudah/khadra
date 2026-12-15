<?php

namespace App\Shared\Http\Middleware;

use App\Shared\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStatefulSession
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        if (!$request->hasSession()) {
            return ApiResponse::error(
                'A stateful session is required.',
                403
            );
        }

        if ($request->bearerToken() !== null) {
            return ApiResponse::error(
                'Bearer tokens are not supported for this endpoint.',
                403
            );
        }

        return $next($request);
    }
}