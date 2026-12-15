<?php

namespace App\Shared\Http\Middleware;

use App\Shared\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdministrativeTwoFactor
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

        if (
            $user->hasAnyRole(['admin', 'super_admin']) &&
            !$user->securitySetting()
                ->first()
                ?->hasTwoFactorEnabled()
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Two-factor authentication is required.',
                'code' => 'TWO_FACTOR_ENROLLMENT_REQUIRED',
                'errors' => (object) [],
            ], 403, [
                'Cache-Control' => 'no-store',
            ]);
        }

        return $next($request);
    }
}