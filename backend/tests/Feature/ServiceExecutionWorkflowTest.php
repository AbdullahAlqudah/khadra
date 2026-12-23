<?php

namespace Tests\Feature;

use App\Modules\Projects\Services\ProjectService;
use App\Modules\Services\Services\AgriculturalServiceManager;
use App\Modules\Services\Services\ServiceExecutionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\CreatesBusinessTestData;
use Tests\TestCase;

final class ServiceExecutionWorkflowTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesBusinessTestData;

    public function test_accepted_service_runs_through_project_and_customer_delivery(): void
    {
        $organization = $this->createTestOrganization();
        $customer = $this->createTestUser();
        $admin = $this->createTestUser();
        $foreign = $this->createTestUser();

        DB::table('currencies')->upsert([[
            'code' => 'JOD',
            'name_ar' => 'Dinar',
            'name_en' => 'Dinar',
            'symbol' => 'JD',
            'decimal_places' => 3,
            'is_active' => true,
        ]], ['code'], ['is_active']);

        $services = app(AgriculturalServiceManager::class);
        $execution = app(ServiceExecutionService::class);
        $projects = app(ProjectService::class);

        $service = $services->saveService([
            'organization_id' => $organization->id,
            'name_ar' => 'Test irrigation',
            'name_en' => 'Test irrigation',
            'service_type' => 'irrigation',
            'is_active' => true,
        ]);

        $request = $services->createRequest(
            $customer->id,
            $service->public_id,
            [
                'description' => 'Prepare irrigation system',
                'country_code' => 'JO',
                'region' => 'Amman',
            ]
        );

        $quote = $services->quote(
            $admin->id,
            $request->public_id,
            [
                'amount' => '30.000',
                'currency_code' => 'JOD',
                'scope' => 'Install approved irrigation components',
                'valid_until' => now()->addDay()->toDateString(),
            ]
        );

        $services->accept(
            $customer->id,
            $request->public_id,
            $quote->public_id
        );

        $input = [
            'budget' => '20.000',
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addDay()->toDateString(),
        ];

        $link = $execution->create(
            $request->public_id,
            $admin->id,
            $input
        );

        $projectId = $link['project_public_id'];

        $this->assertSame(
            $projectId,
            $execution->create(
                $request->public_id,
                $admin->id,
                $input
            )['project_public_id']
        );

        $this->assertArrayNotHasKey(
            'project_public_id',
            $execution->details($request->id)
        );

        try {
            $projects->action(
                $admin->id,
                $projectId,
                'status',
                ['status' => 'active']
            );

            $this->fail('Project started before service execution.');
        } catch (HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }

        $services->transition($request->public_id, [
            'action' => 'schedule',
            'scheduled_date' => now()->toDateString(),
        ]);

        $services->transition($request->public_id, [
            'action' => 'start',
        ]);

        $phase = $projects->action(
            $admin->id,
            $projectId,
            'phase',
            [
                'name' => 'Installation',
                'sort_order' => 1,
            ]
        )['phases']->first();

        $task = $projects->action(
            $admin->id,
            $projectId,
            'task',
            [
                'project_phase_id' => $phase->id,
                'title' => 'Install irrigation equipment',
                'priority' => 'normal',
            ]
        )['tasks']->first();

        $projects->action(
            $admin->id,
            $projectId,
            'status',
            ['status' => 'active']
        );

        $projects->action(
            $admin->id,
            $projectId,
            'task-status',
            ['task_id' => $task->id, 'status' => 'in_progress']
        );

        $projects->action(
            $admin->id,
            $projectId,
            'task-status',
            ['task_id' => $task->id, 'status' => 'completed']
        );

        $projects->action(
            $admin->id,
            $projectId,
            'status',
            ['status' => 'completed']
        );

        try {
            $services->transition($request->public_id, [
                'action' => 'complete',
            ]);

            $this->fail('Service completed without customer acceptance.');
        } catch (HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }

        $report = $execution->report(
            $request->public_id,
            $admin->id,
            [
                'summary' => 'All irrigation components were installed.',
                'request_key' => (string) Str::uuid(),
            ]
        )['latest_report'];

        try {
            $execution->decide(
                $request->public_id,
                $report->public_id,
                $foreign->id,
                ['decision' => 'accepted']
            );

            $this->fail('Foreign customer accepted delivery.');
        } catch (HttpException $exception) {
            $this->assertSame(404, $exception->getStatusCode());
        }

        $execution->decide(
            $request->public_id,
            $report->public_id,
            $customer->id,
            [
                'decision' => 'changes_requested',
                'comment' => 'Clarify the installation details.',
            ]
        );

        $revised = $execution->report(
            $request->public_id,
            $admin->id,
            [
                'summary' => 'Installation completed with verified pipe connections.',
                'request_key' => (string) Str::uuid(),
            ]
        )['latest_report'];

        $this->assertSame(2, (int) $revised->version);

        $execution->decide(
            $request->public_id,
            $revised->public_id,
            $customer->id,
            ['decision' => 'accepted']
        );

        $completed = $services->transition(
            $request->public_id,
            ['action' => 'complete']
        );

        $this->assertSame('completed', $completed->status);

        $this->assertDatabaseHas(
            'agricultural_service_execution_reports',
            ['public_id' => $report->public_id, 'status' => 'changes_requested']
        );
    }

    public function test_admin_execution_routes_require_security(): void
    {
        foreach ([
            'api.v1.admin.agricultural-services.execution.create',
            'api.v1.admin.agricultural-services.execution.report',
            'api.v1.admin.projects.material-readiness',
        ] as $name) {
            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route);

            foreach ([
                'auth:web',
                'session.security',
                'account.active',
                'admin.2fa',
                'role:super_admin',
            ] as $middleware) {
                $this->assertContains(
                    $middleware,
                    $route->gatherMiddleware()
                );
            }
        }
    }
}