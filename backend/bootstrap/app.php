<?php

use App\Shared\Http\Middleware\EnsureAccountIsActive;
use App\Shared\Http\Middleware\EnsureAdministrativeTwoFactor;
use App\Shared\Http\Middleware\EnsureStatefulSession;
use App\Shared\Http\Middleware\EnsureSessionSecurityVersion;
use App\Shared\Http\Middleware\PreventSensitiveResponseCaching;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(
    basePath: dirname(__DIR__)
)
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware): void {

        $middleware->statefulApi();

        $middleware->alias([
            'account.active' =>
            EnsureAccountIsActive::class,

            'stateful.session' =>
            EnsureStatefulSession::class,

            'sensitive.no-cache' =>
            PreventSensitiveResponseCaching::class,

            'session.security' =>
            EnsureSessionSecurityVersion::class,

            'admin.2fa' =>
            EnsureAdministrativeTwoFactor::class,

            'role' =>
            RoleMiddleware::class,

            'permission' =>
            PermissionMiddleware::class,

            'role_or_permission' =>
            RoleOrPermissionMiddleware::class,


            'legal.consents' =>
            \App\Shared\Http\Middleware\EnsureRequiredLegalConsents::class,

            'workspace.context' =>
            \App\Shared\Http\Middleware\EnsureWorkspaceContext::class,

        ]);
    })

    ->withExceptions(function (Exceptions $exceptions): void {

        $exceptions->shouldRenderJsonWhen(
            function (
                Request $request,
                Throwable $exception
            ): bool {
                return $request->is('api/*')
                    || $request->expectsJson();
            }
        );

        $exceptions->render(
            function (
                LockTimeoutException $exception,
                Request $request
            ) {
                if ($request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Another request is being processed. Please retry.',
                        'errors' => (object) [],
                    ], 429, [
                        'Retry-After' => '5',
                        'Cache-Control' => 'no-store',
                    ]);
                }
            }
        );

        $exceptions->respond(
            function (Response $response): Response {

                if (request()->is('api/v1/auth/*')) {
                    $response->headers->set(
                        'Cache-Control',
                        'no-store, private'
                    );
                }

                return $response;
            }
        );
    })

    ->create();
