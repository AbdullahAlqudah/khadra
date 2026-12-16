<?php

namespace Tests\Feature;

use App\Modules\Procurement\Services\ProcurementOperationsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\CreatesBusinessTestData;
use Tests\TestCase;

final class ProcurementOperationsTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesBusinessTestData;

    public function test_submitted_queue_is_organization_scoped(): void
    {
        $organization = $this->createTestOrganization();
        $foreign = $this->createTestOrganization();
        $actor = $this->createTestUser();

        foreach ([
            [$organization->id, 'submitted'],
            [$organization->id, 'draft'],
            [$foreign->id, 'submitted'],
        ] as [$owner, $status]) {
            DB::table('purchase_requests')->insert([
                'public_id' => (string) Str::ulid(),
                'organization_id' => $owner,
                'requested_by' => $actor->id,
                'reference' => 'PR-'.Str::ulid(),
                'status' => $status,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $service = app(ProcurementOperationsService::class);

        $report = $service->overview($organization->id);

        $this->assertSame(
            1,
            $report['counts']['submitted_requests']
        );

        $this->assertArrayNotHasKey(
            'pending_payments',
            $report['counts']
        );

        $queue = $service->queue(
            $organization->id,
            'submitted_requests',
            1
        );

        $this->assertSame(1, $queue->total());
        $this->assertSame(
            'requests',
            $queue->items()[0]->target_tab
        );
    }

    public function test_payment_queue_requires_review_permission(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(0);

        app(ProcurementOperationsService::class)
            ->queue(1, 'pending_payments', 1, false);
    }

    public function test_unknown_queue_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        app(ProcurementOperationsService::class)
            ->queue(1, 'unknown', 1);
    }

    public function test_policy_queue_is_organization_scoped(): void
    {
        $organization = $this->createTestOrganization();

        $this->assertSame(
            0,
            app(ProcurementOperationsService::class)
                ->policyPlans($organization->id, 1)
                ->total()
        );
    }

    public function test_routes_preserve_security_permissions(): void
    {
        foreach ([
            'overview',
            'queue',
            'policies',
        ] as $name) {
            $route = Route::getRoutes()->getByName(
                'api.v1.admin.procurement.operations.'.$name
            );

            $this->assertNotNull($route);
            $this->assertContains('GET', $route->methods());
            $this->assertNotContains('POST', $route->methods());

            foreach ([
                'auth:web',
                'account.active',
                'session.security',
                'admin.2fa',
                'role:super_admin',
                'permission:organizations.view',
                'permission:procurement.view',
            ] as $middleware) {
                $this->assertContains(
                    $middleware,
                    $route->gatherMiddleware()
                );
            }

            if ($name === 'policies') {
                $this->assertContains(
                    'permission:inventory.view',
                    $route->gatherMiddleware()
                );
                $this->assertContains(
                    'permission:procurement.create',
                    $route->gatherMiddleware()
                );
            }
        }
    }

    public function test_guest_cannot_access_operations(): void
    {
        $this->getJson(
            '/api/v1/admin/procurement/organizations/'
            .'01ARZ3NDEKTSV4RRFFQ69G5FAV/operations-overview'
        )->assertUnauthorized();
    }
}