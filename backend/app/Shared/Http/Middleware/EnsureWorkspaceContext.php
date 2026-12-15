<?php

namespace App\Shared\Http\Middleware;

use App\Models\User;
use App\Shared\Services\Authorization\WorkspaceContextService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWorkspaceContext
{
    public function __construct(
        private readonly WorkspaceContextService $context
    ) {}

    public function handle(
        Request $request,
        Closure $next,
        ?string $type = null,
        string $mode = 'access'
    ): Response {
        $actor = $request->user();

        abort_unless(
            $actor instanceof User,
            401
        );

        abort_unless(
            in_array(
                $mode,
                ['access', 'operational'],
                true
            ),
            500
        );

        $key = $request->header('X-Workspace-Key');

        if (!is_string($key) || trim($key) === '') {
            return response()->json([
                'success' => false,
                'message' => 'Workspace selection is required.',
                'code' => 'WORKSPACE_REQUIRED',
            ], 422);
        }

        $workspace = $this->context->resolve(
            $actor,
            $key,
            $type,
            $mode === 'operational'
        );

        $request->attributes->set(
            'workspace',
            $workspace
        );

        return $next($request);
    }
}