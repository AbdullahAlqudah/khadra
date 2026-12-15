<?php

namespace App\Shared\Http\Middleware;

use App\Models\User;
use App\Shared\Services\Legal\UserConsentService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRequiredLegalConsents
{
    public function __construct(
        private readonly UserConsentService $consents
    ) {}

    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $actor = $request->user();

        if (!$actor instanceof User) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401)->header(
                'Cache-Control',
                'no-store'
            );
        }

        $pending = $this->consents->pending($actor);

        if (count($pending) > 0) {
            return response()->json([
                'success' => false,
                'message' =>
                    'Required legal policies must be accepted.',
                'code' => 'LEGAL_CONSENT_REQUIRED',
                'data' => [
                    'policies' => $pending,
                ],
            ], 403)->header(
                'Cache-Control',
                'no-store'
            );
        }

        return $next($request);
    }
}