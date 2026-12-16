<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TransferAuditIntegrationTest extends TestCase
{
    public function test_customer_binding_schema_exists(): void
    {
        $this->assertTrue(app()->environment('testing'));

        $database = DB::connection()->getDatabaseName();

        $this->assertTrue(
            $database === ':memory:'
            || $database === 'khadra_testing_wamp_20261216_141205'
        );

        $this->assertTrue(
            Schema::hasColumns('payment_transfer_records', [
                'customer_id',
                'customer_binding_verified_at',
            ])
        );

        $this->assertTrue(
            Schema::hasColumns('payment_transfer_reviews', [
                'transfer_id',
                'actor_id',
                'previous_status',
                'next_status',
                'statement_fingerprint',
                'created_at',
            ])
        );
    }

    public function test_history_route_is_protected(): void
    {
        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($route) =>
                str_ends_with(
                    $route->uri(),
                    'admin/finance/transfers/{transfer}/history'
                )
            );

        $this->assertNotNull($route);

        foreach ([
            'auth:web',
            'session.security',
            'account.active',
            'admin.2fa',
            'role:super_admin',
            'sensitive.no-cache',
        ] as $middleware) {
            $this->assertContains(
                $middleware,
                $route->gatherMiddleware()
            );
        }

        $this->assertContains('GET', $route->methods());
        $this->assertNotContains('POST', $route->methods());
    }
}