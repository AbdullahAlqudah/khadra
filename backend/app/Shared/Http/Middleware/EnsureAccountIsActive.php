<?php

namespace App\Shared\Http\Middleware;

use App\Shared\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        if (!$user) {
            return ApiResponse::error(
                'Unauthenticated.',
                401
            );
        }

        if ($user->status !== 'active') {
            return ApiResponse::error(
                'Your account is not active.',
                403
            );
        }

        return $next($request);
    }
}