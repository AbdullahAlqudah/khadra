<?php

namespace Tests\Feature;

use Closure;
use Illuminate\Auth\GenericUser;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\Repository;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Route as HttpRoute;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

final class ServiceRouteThrottleIsolationTest extends TestCase
{
    private function executionRoutes(): array
    {
        return array_values(array_filter(Route::getRoutes()->getRoutes(), static function (HttpRoute $route): bool {
            return str_starts_with($route->uri(), 'api/v1/admin/')
                && in_array('POST', $route->methods(), true)
                && preg_match('/agricultural-services|service-execution|ServiceExecution/i', $route->uri().' '.$route->getActionName())
                && preg_match('/execution|project|delivery|deliver/i', $route->uri().' '.$route->getActionName());
        }));
    }

    private function quotas(HttpRoute $route): array
    {
        $quotas = [];
        foreach ($route->gatherMiddleware() as $middleware) {
            if (!is_string($middleware) || !preg_match('/^throttle:(\d+),(\d+)(?:,(.+))?$/', $middleware, $matches)) {
                continue;
            }
            $this->assertNotEmpty($matches[3] ?? '', 'Unscoped quota: '.$route->uri().' '.$middleware);
            $quotas[] = [(int) $matches[1], (int) $matches[2], $matches[3]];
        }
        $this->assertNotEmpty($quotas, 'No numeric quota: '.$route->uri());

        return $quotas;
    }

    public function test_execution_routes_keep_admin_protection_and_scoped_quotas(): void
    {
        $routes = $this->executionRoutes();
        $this->assertNotEmpty($routes, 'Execution write route not found.');
        foreach ($routes as $route) {
            $middleware = $route->gatherMiddleware();
            foreach (['auth:web', 'stateful.session', 'session.security', 'account.active', 'admin.2fa', 'sensitive.no-cache'] as $guard) {
                $this->assertContains($guard, $middleware, $route->uri());
            }
            $this->assertTrue(collect($middleware)->contains(
                fn ($entry) => is_string($entry) && (
                    str_starts_with($entry, 'role:') ||
                    str_starts_with($entry, 'permission:') ||
                    str_starts_with($entry, 'role_or_permission:') ||
                    str_starts_with($entry, 'can:')
                )
            ), $route->uri());
            $this->quotas($route);
        }
    }

    public function test_exhausted_unrelated_bucket_cannot_block_execution_but_execution_remains_limited(): void
    {
        $routes = $this->executionRoutes();
        $this->assertNotEmpty($routes);
        foreach ($this->quotas($routes[0]) as [$limit, $minutes, $prefix]) {
            // Use a local in-memory cache, not the application's cache or actual users.
            $middleware = new ThrottleRequests(new RateLimiter(new Repository(new ArrayStore())));
            $request = Request::create('/synthetic-service-acceptance', 'POST');
            $request->setUserResolver(static fn () => new GenericUser(['id' => 2147483000]));
            $next = static fn () => response('ok', 200);
            $this->assertSame(200, $middleware->handle($request, $next, 1, 1)->getStatusCode());
            $this->assertThrottled(fn () => $middleware->handle($request, $next, 1, 1));
            $this->assertGreaterThan(0, $limit);
            $this->assertLessThanOrEqual(1000, $limit);
            for ($i = 0; $i < $limit; $i++) {
                $this->assertSame(200, $middleware->handle($request, $next, $limit, $minutes, $prefix)->getStatusCode());
            }
            $this->assertThrottled(fn () => $middleware->handle($request, $next, $limit, $minutes, $prefix));

            // A distinct account keeps its own allowance even while this one is blocked.
            $request->setUserResolver(static fn () => new GenericUser(['id' => 2147483001]));
            $this->assertSame(200, $middleware->handle($request, $next, $limit, $minutes, $prefix)->getStatusCode());
        }
    }

    private function assertThrottled(Closure $run): void
    {
        try {
            $run();
            $this->fail('Exhausted quota did not block the request.');
        } catch (HttpException $exception) {
            $this->assertSame(429, $exception->getStatusCode());
            $this->assertArrayHasKey('Retry-After', $exception->getHeaders());
        }
    }
}
