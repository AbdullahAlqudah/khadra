<?php

namespace Tests\Feature;

use App\Modules\Equipment\Services\CustomerRentalService;
use App\Modules\Equipment\Services\EquipmentAvailabilityService;
use App\Modules\Logistics\Services\OperationsWorkflowAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

final class OperationsWorkflowAuditTest extends TestCase
{
    public function test_audit_structure(): void
    {
        $report = app(OperationsWorkflowAudit::class)->inspect();

        $this->assertCount(6, $report['violations']);
        $this->assertCount(5, $report['attention']);
        $this->assertTrue($report['read_only']);

        $this->assertSame(
            array_sum($report['violations']) === 0,
            $report['healthy']
        );
    }

    public function test_overdue_rentals_match_database(): void
    {
        $report = app(OperationsWorkflowAudit::class)->inspect();

        $expected = DB::table('equipment_rentals')
            ->where('status', 'active')
            ->where('ends_on', '<', today()->toDateString())
            ->count();

        $this->assertSame(
            $expected,
            $report['attention']['overdue_rentals']
        );
    }

    public function test_audit_does_not_modify_deliveries(): void
    {
        $before = DB::table('logistics_deliveries')
            ->orderBy('id')->get()->toJson();

        app(OperationsWorkflowAudit::class)->inspect();

        $this->assertSame(
            $before,
            DB::table('logistics_deliveries')
                ->orderBy('id')->get()->toJson()
        );
    }

    public function test_missing_equipment_returns_not_found(): void
    {
        $this->expectException(NotFoundHttpException::class);

        app(EquipmentAvailabilityService::class)->inspect(
            (string) Str::ulid(),
            today()->toDateString(),
            today()->addDay()->toDateString()
        );
    }

    public function test_missing_rental_cannot_be_cancelled(): void
    {
        $this->expectException(NotFoundHttpException::class);

        app(CustomerRentalService::class)->cancel(
            0,
            (string) Str::ulid()
        );
    }

    public function test_customer_routes_require_authentication(): void
    {
        foreach ([
            'operations.equipment.availability',
            'operations.rentals.cancel',
        ] as $name) {
            $route = Route::getRoutes()->getByName($name);

            if (!$route) {
                $route = collect(Route::getRoutes()->getRoutes())
                    ->first(fn ($route) => str_ends_with(
                        (string) $route->getName(),
                        $name
                    ));
            }

            $this->assertNotNull($route);

            foreach ([
                'auth:web',
                'stateful.session',
                'session.security',
                'account.active',
                'sensitive.no-cache',
            ] as $middleware) {
                $this->assertContains(
                    $middleware,
                    $route->gatherMiddleware()
                );
            }
        }
    }

    public function test_admin_routes_require_two_factor_security(): void
    {
        foreach ([
            'admin.erp.workflow-audit',
            'admin.operations.deliveries.history',
        ] as $name) {
            $route = collect(Route::getRoutes()->getRoutes())
                ->first(fn ($route) => str_ends_with(
                    (string) $route->getName(),
                    $name
                ));

            $this->assertNotNull($route);

            foreach ([
                'auth:web',
                'admin.2fa',
                'role:super_admin',
                'account.active',
                'session.security',
            ] as $middleware) {
                $this->assertContains(
                    $middleware,
                    $route->gatherMiddleware()
                );
            }
        }
    }
}