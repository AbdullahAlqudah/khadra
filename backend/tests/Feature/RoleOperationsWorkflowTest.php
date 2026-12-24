<?php

namespace Tests\Feature;

use App\Modules\Partners\Http\Controllers\PartnerOperationsController;
use App\Modules\Workforce\Http\Controllers\EmployeeOperationsController;
use App\Modules\Workforce\Services\AdminWorkLogService;
use App\Modules\Services\Services\AgriculturalServiceManager;
use App\Modules\Nursery\Services\NurseryProductionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\CreatesWorkforceTestData;
use Tests\TestCase;

class RoleOperationsWorkflowTest extends TestCase
{
    use DatabaseTransactions, CreatesWorkforceTestData;

    private function requestFor($user, array $workspace, array $input = []): Request
    {
        $request = Request::create('/', 'POST', $input);
        $request->setUserResolver(fn () => $user);
        $request->attributes->set('workspace', $workspace);
        return $request;
    }

    private function expectStatus(int $status, callable $operation): void
    {
        try {
            $operation();
            $this->fail('Operation was not rejected.');
        } catch (HttpException $e) {
            $this->assertSame($status, $e->getStatusCode());
        }
    }

    private function partnerWorkspace($organization, string $code): array
    {
        return ['type' => 'partner', 'owner_type' => 'organization', 'operational' => true,
            'membership_role' => 'owner', 'organization_public_id' => $organization->public_id,
            'activities' => [['code' => $code, 'operational' => true]]];
    }

    public function test_routes_require_session_and_workspace_context(): void
    {
        $contracts = [
            'employee-operations.index' => 'employee',
            'employee-operations.logs.submit' => 'employee',
            'partner-operations.nursery.index' => 'partner',
            'partner-operations.nursery.store' => 'partner',
            'partner-operations.nursery.events' => 'partner',
            'partner-operations.services.index' => 'partner',
            'partner-operations.services.quote' => 'partner',
        ];
        foreach ($contracts as $name => $scope) {
            $route = Route::getRoutes()->getByName('api.v1.'.$name);
            $this->assertNotNull($route, $name);
            foreach (['stateful.session', 'sensitive.no-cache', 'auth:web', 'session.security', 'account.active', 'workspace.context:'.$scope.',operational'] as $middleware) {
                $this->assertContains($middleware, $route->gatherMiddleware(), $name);
            }
        }
        $this->getJson('/api/v1/employee-operations')->assertUnauthorized();
        $this->postJson('/api/v1/employee-operations/work-logs')->assertUnauthorized();
        $this->getJson('/api/v1/partner-operations/nursery')->assertUnauthorized();
        $this->getJson('/api/v1/partner-operations/services')->assertUnauthorized();
    }

    public function test_employee_reads_only_own_records_and_submits_pending_log_once(): void
    {
        $org = $this->createTestOrganization();
        $employee = $this->createTestEmployee($org);
        $other = $this->createTestEmployee($org);
        $hidden = $this->createTestWorkLog($other, ['description' => 'Other employee private log']);
        $actor = $employee->organizationMember->user;
        $workspace = ['public_id' => $employee->public_id];
        $request = $this->requestFor($actor, $workspace, [
            'started_at' => now()->subDays(2)->setTime(8, 0)->toIso8601String(),
            'ended_at' => now()->subDays(2)->setTime(10, 0)->toIso8601String(),
            'break_minutes' => 15,
            'description' => 'Maintenance inspection',
            'status' => 'approved',
            'employee_id' => $other->id,
        ]);
        $controller = app(EmployeeOperationsController::class);
        $response = $controller->submit($request, app(AdminWorkLogService::class));
        $this->assertSame(201, $response->getStatusCode());
        $id = $response->getData(true)['data']['public_id'];
        $this->assertDatabaseHas('work_logs', ['public_id' => $id, 'employee_id' => $employee->id,
            'status' => 'pending', 'worked_minutes' => 105, 'approved_by_user_id' => null]);
        $this->expectStatus(409, fn () => $controller->submit($request, app(AdminWorkLogService::class)));
        $logs = $controller->index($request)->getData(true)['data']['logs'];
        $this->assertContains($id, array_column($logs, 'public_id'));
        $this->assertNotContains($hidden->public_id, array_column($logs, 'public_id'));
        $this->expectStatus(404, fn () => $controller->index($this->requestFor($actor, ['public_id' => $other->public_id])));
    }

    public function test_partner_activity_and_membership_are_both_required(): void
    {
        $org = $this->createTestOrganization();
        $actor = $this->createTestUser();
        $workspace = $this->partnerWorkspace($org, 'nursery');
        $controller = app(PartnerOperationsController::class);
        $this->assertTrue(PartnerOperationsController::allows($workspace, 'nursery'));
        $this->assertFalse(PartnerOperationsController::allows($workspace, 'service_provider'));
        $this->assertFalse(PartnerOperationsController::allows(array_replace($workspace, ['operational' => false]), 'nursery'));
        $this->assertFalse(PartnerOperationsController::allows(array_replace($workspace, ['membership_role' => 'member']), 'nursery'));
        $this->expectStatus(403, fn () => $controller->nursery($this->requestFor($actor, $workspace)));
        $this->createTestMembership($org, $actor, ['membership_role' => 'owner']);
        $this->assertSame([], $controller->nursery($this->requestFor($actor, $workspace))->getData(true)['data']['batches']);
        $this->expectStatus(403, fn () => $controller->services($this->requestFor($actor, $workspace)));
        $this->expectStatus(404, fn () => $controller->batchEvent($this->requestFor($actor, $workspace), (string) Str::ulid(), app(NurseryProductionService::class)));
    }

    public function test_nursery_production_reuses_existing_rules_and_denies_cross_organization_events(): void
    {
        $org = $this->createTestOrganization();
        $other = $this->createTestOrganization();
        $actor = $this->createTestUser();
        $this->createTestMembership($org, $actor, ['membership_role' => 'owner']);
        $token = (string) Str::ulid();
        $family = DB::table('plant_families')->insertGetId([
            'public_id' => (string) Str::ulid(), 'scientific_name' => 'Test family '.$token,
            'name_ar' => 'Test', 'name_en' => 'Test', 'is_active' => true,
        ]);
        $plant = (string) Str::ulid();
        DB::table('plant_species')->insert([
            'public_id' => $plant, 'plant_family_id' => $family, 'scientific_name' => 'Test species '.$token,
            'slug' => strtolower($token), 'name_ar' => 'Test', 'name_en' => 'Test', 'plant_type' => 'tree',
            'publication_status' => 'published', 'is_active' => true,
        ]);
        $workspace = $this->partnerWorkspace($org, 'nursery');
        $controller = app(PartnerOperationsController::class);
        $service = app(NurseryProductionService::class);
        $request = $this->requestFor($actor, $workspace, [
            'plant' => $plant, 'reference' => 'TEST-'.$token, 'propagation_method' => 'seed',
            'initial_quantity' => 10, 'started_on' => today()->toDateString(),
            'organization_id' => $other->id,
        ]);
        $id = $controller->createBatch($request, $service)->getData(true)['data']['public_id'];
        $this->assertDatabaseHas('nursery_production_batches', ['public_id' => $id, 'organization_id' => $org->id]);
        $event = $this->requestFor($actor, $workspace, [
            'request_key' => 'LOSS-'.$token, 'event_type' => 'loss', 'quantity' => 2, 'notes' => 'Damaged seedlings',
        ]);
        $first = $controller->batchEvent($event, $id, $service)->getData(true)['data']['public_id'];
        $second = $controller->batchEvent($event, $id, $service)->getData(true)['data']['public_id'];
        $this->assertSame($first, $second);
        $this->assertDatabaseHas('nursery_production_batches', ['public_id' => $id, 'lost_quantity' => 2]);
        $this->createTestMembership($other, $actor, ['membership_role' => 'owner']);
        $foreign = $this->requestFor($actor, $this->partnerWorkspace($other, 'nursery'), $event->all());
        $this->expectStatus(404, fn () => $controller->batchEvent($foreign, $id, $service));
    }

    public function test_provider_only_sees_and_quotes_owned_request_and_does_not_requote(): void
    {
        $org = $this->createTestOrganization();
        $other = $this->createTestOrganization();
        $actor = $this->createTestUser();
        $customer = $this->createTestUser();
        $this->createTestMembership($org, $actor, ['membership_role' => 'owner']);
        $this->createTestCurrency();
        $makeRequest = function ($organization) use ($customer) {
            $service = DB::table('agricultural_services')->insertGetId([
                'public_id' => (string) Str::ulid(), 'organization_id' => $organization->id,
                'name_ar' => 'Service', 'name_en' => 'Service', 'service_type' => 'maintenance',
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $id = (string) Str::ulid();
            DB::table('agricultural_service_requests')->insert([
                'public_id' => $id, 'agricultural_service_id' => $service, 'user_id' => $customer->id,
                'description' => 'Test service', 'country_code' => 'JO', 'region' => 'Amman',
                'status' => 'requested', 'created_at' => now(), 'updated_at' => now(),
            ]);
            return $id;
        };
        $owned = $makeRequest($org);
        $foreign = $makeRequest($other);
        $workspace = $this->partnerWorkspace($org, 'service_provider');
        $request = $this->requestFor($actor, $workspace, [
            'amount' => '15.500', 'currency_code' => 'JOD', 'scope' => 'Inspection',
            'valid_until' => now()->addDays(5)->toDateString(),
        ]);
        $controller = app(PartnerOperationsController::class);
        $manager = app(AgriculturalServiceManager::class);
        $rows = $controller->services($request)->getData(true)['data']['requests'];
        $this->assertContains($owned, array_column($rows, 'public_id'));
        $this->assertNotContains($foreign, array_column($rows, 'public_id'));
        $this->expectStatus(404, fn () => $controller->quote($request, $foreign, $manager));
        $this->assertSame(201, $controller->quote($request, $owned, $manager)->getStatusCode());
        $this->assertDatabaseHas('agricultural_service_requests', ['public_id' => $owned, 'status' => 'quoted']);
        $this->assertDatabaseHas('agricultural_service_requests', ['public_id' => $foreign, 'status' => 'requested']);
        $this->expectStatus(409, fn () => $controller->quote($request, $owned, $manager));
    }
}
