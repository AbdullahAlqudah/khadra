<?php

namespace App\Shared\Http\Middleware;

use App\Modules\Identity\Services\SessionSecurityService;
use App\Shared\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSessionSecurityVersion
{
    public function __construct(
        private readonly SessionSecurityService $sessionSecurity
    ) {}

    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = Auth::guard('web')->user();

        if (!$user) {
            return ApiResponse::error(
                'Unauthenticated.',
                401
            );
        }

        if (!$this->sessionSecurity->isValid(
            $request,
            $user
        )) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();

            $request->session()->regenerateToken();

            $response = ApiResponse::error(
                'Your session has expired. Please log in again.',
                401
            );

            $response->headers->set(
                'Cache-Control',
                'no-store'
            );

            return $response;
        }

        return $next($request);
    }
}