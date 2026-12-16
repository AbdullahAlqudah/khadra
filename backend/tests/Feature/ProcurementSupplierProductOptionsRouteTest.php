<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class ProcurementSupplierProductOptionsRouteTest extends TestCase
{
    public function test_supplier_product_options_is_read_only_and_protected(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.admin.procurement.supplier-products.options');
        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertNotContains('POST', $route->methods());
        foreach (['auth:web', 'session.security', 'account.active', 'admin.2fa',
            'role:super_admin', 'permission:procurement.create'] as $middleware) {
            $this->assertContains($middleware, $route->gatherMiddleware());
        }
    }

    public function test_procurement_payment_confirmation_routes_are_protected(): void
    {
        foreach ([
            'api.v1.admin.procurement.payments.confirm-external' => 'POST',
            'api.v1.admin.procurement.payments.review-queue' => 'GET',
        ] as $name => $method) {
            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route);
            $this->assertContains($method, $route->methods());

            foreach ([
                'auth:web',
                'session.security',
                'account.active',
                'admin.2fa',
                'role:super_admin',
                'permission:procurement.view',
                'permission:procurement.approve',
            ] as $middleware) {
                $this->assertContains(
                    $middleware,
                    $route->gatherMiddleware()
                );
            }
        }
    }

    public function test_procurement_planning_routes_preserve_permissions(): void
    {
        foreach ([
            'api.v1.admin.procurement.replenishment.plan' => 'GET',
            'api.v1.admin.procurement.replenishment.store' => 'POST',
            'api.v1.admin.procurement.supplier-performance' => 'GET',
        ] as $name => $method) {
            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route);
            $this->assertContains($method, $route->methods());

            foreach ([
                'auth:web',
                'session.security',
                'account.active',
                'admin.2fa',
                'role:super_admin',
                'permission:procurement.view',
            ] as $middleware) {
                $this->assertContains($middleware, $route->gatherMiddleware());
            }

            if (str_contains($name, 'replenishment.')) {
                $this->assertContains(
                    'permission:procurement.create',
                    $route->gatherMiddleware()
                );

                $this->assertContains(
                    'permission:inventory.view',
                    $route->gatherMiddleware()
                );
            }
        }
    }

    public function test_reorder_policy_routes_are_protected(): void
    {
        foreach ([
            'index' => 'GET',
            'store' => 'POST',
        ] as $action => $method) {
            $route = Route::getRoutes()->getByName(
                'api.v1.admin.procurement.reorder-policies.' . $action
            );

            $this->assertNotNull($route);
            $this->assertContains($method, $route->methods());

            foreach ([
                'auth:web',
                'session.security',
                'account.active',
                'admin.2fa',
                'role:super_admin',
                'permission:procurement.view',
                'permission:procurement.create',
                'permission:inventory.view',
            ] as $middleware) {
                $this->assertContains($middleware, $route->gatherMiddleware());
            }

            if ($action === 'store') {
                $this->assertContains(
                    'permission:procurement.approve',
                    $route->gatherMiddleware()
                );

                $this->assertContains(
                    'permission:inventory.update',
                    $route->gatherMiddleware()
                );
            }
        }
    }

    public function test_quality_claim_routes_preserve_security(): void
    {
        foreach ([
            'index' => 'GET',
            'store' => 'POST',
            'close' => 'POST',
        ] as $action => $method) {
            $route = Route::getRoutes()->getByName(
                'api.v1.admin.procurement.quality-claims.' . $action
            );

            $this->assertNotNull($route);
            $this->assertContains($method, $route->methods());

            foreach ([
                'auth:web', 'session.security', 'account.active',
                'admin.2fa', 'role:super_admin',
                'permission:procurement.view',
            ] as $middleware) {
                $this->assertContains($middleware, $route->gatherMiddleware());
            }

            if ($action === 'close') {
                $this->assertContains(
                    'permission:procurement.approve',
                    $route->gatherMiddleware()
                );
            }

            if ($action === 'store') {
                $this->assertContains(
                    'permission:procurement.create',
                    $route->gatherMiddleware()
                );
            }
        }

        foreach (['index', 'respond'] as $action) {
            $route = Route::getRoutes()->getByName(
                'api.v1.supplier-workspace.purchase-orders.quality-claims.' . $action
            );

            $this->assertNotNull($route);
            $this->assertContains('auth:web', $route->gatherMiddleware());
            $this->assertContains('account.active', $route->gatherMiddleware());
            $this->assertContains('session.security', $route->gatherMiddleware());
        }
    }

    public function test_guest_cannot_read_supplier_product_candidates(): void
    {
        $this->getJson('/api/v1/admin/procurement/organizations/01ARZ3NDEKTSV4RRFFQ69G5FAV/supplier-product-options')
            ->assertUnauthorized();
    }
}
