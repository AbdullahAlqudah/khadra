<?php

namespace Tests\Feature;

use App\Modules\Commerce\Services\MarketplaceDeliveryMonitor;
use App\Modules\Commerce\Services\MarketplaceFulfillmentService;
use App\Modules\Commerce\Services\MarketplaceReturnService;
use App\Modules\Logistics\Services\LogisticsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\CreatesBusinessTestData;
use Tests\TestCase;

final class MarketplaceDeliveryGovernanceTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesBusinessTestData;

    public function test_monitor_is_read_only_and_has_no_customer_private_data(): void
    {
        $service = app(MarketplaceDeliveryMonitor::class);
        $before = DB::table('logistics_deliveries')->orderBy('id')->get()->toJson();
        $report = $service->inspect();
        $this->assertSame(DB::table('marketplace_returns')->where('status', 'requested')->count(), $report['open_returns']);
        $this->assertSame(DB::table('logistics_deliveries')->where('status', 'in_transit')->count(), $report['fleet_in_transit']);
        $this->assertGreaterThanOrEqual(0, $report['seller_dispatch_pending']);
        $this->assertSame($before, DB::table('logistics_deliveries')->orderBy('id')->get()->toJson());
        $this->assertSame([
            'paid_without_destination', 'seller_dispatch_pending', 'awaiting_customer_receipt',
            'oldest_unconfirmed_dispatch', 'open_returns', 'oldest_open_return',
            'fleet_scheduled', 'fleet_in_transit', 'fleet_past_scheduled_time',
        ], array_keys($report));
    }

    public function test_monitor_route_is_read_only_and_keeps_admin_security(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.admin.operations.marketplace-delivery-monitor');
        $this->assertNotNull($route);
        $this->assertSame('api/v1/admin/operations/marketplace-delivery-monitor', $route->uri());
        $this->assertEmpty(array_diff($route->methods(), ['GET', 'HEAD']));
        foreach (['stateful.session', 'auth:web', 'session.security', 'account.active', 'sensitive.no-cache', 'admin.2fa', 'role:super_admin'] as $middleware) {
            $this->assertContains($middleware, $route->gatherMiddleware());
        }
        $this->getJson('/api/v1/admin/operations/marketplace-delivery-monitor')->assertUnauthorized();
    }

    public function test_seller_queues_remain_scoped_for_every_filter(): void
    {
        $shipping = app(MarketplaceFulfillmentService::class);
        $returns = app(MarketplaceReturnService::class);
        foreach ([null, 'awaiting_dispatch', 'dispatched', 'delivered'] as $filter) {
            $this->assertSame(0, $shipping->sellerQueue(0, $filter)['meta']['total']);
        }
        foreach ([null, 'requested', 'rejected', 'refunded'] as $filter) {
            $this->assertSame(0, $returns->sellerReturns(0, $filter)['meta']['total']);
        }
    }

    public function test_stale_delivery_transition_does_not_create_event_and_retry_is_idempotent(): void
    {
        $actor = $this->createTestUser();
        $org = $this->createTestOrganization();
        $driver = $this->createTestUser();
        $service = app(LogisticsService::class);
        $vehicle = $service->create('vehicles', [
            'organization_id' => $org->id,
            'registration_number' => 'TEST-'.Str::ulid(),
            'vehicle_type' => 'van',
        ], $actor->id);
        $fleetDriver = $service->create('drivers', [
            'organization_id' => $org->id,
            'user_id' => $driver->id,
            'license_expires_on' => today()->addYear()->toDateString(),
        ], $actor->id);
        $delivery = $service->create('deliveries', [
            'organization_id' => $org->id,
            'fleet_vehicle_id' => $vehicle->id,
            'fleet_driver_id' => $fleetDriver->id,
            'origin' => 'Test greenhouse',
            'destination' => 'Test warehouse',
            'scheduled_at' => now()->addDay()->toDateTimeString(),
        ], $actor->id);
        $this->assertSame('scheduled', $delivery->status);
        $events = DB::table('delivery_events')->where('logistics_delivery_id', $delivery->id);
        $this->assertSame(1, $events->count());
        $service->transition($delivery->public_id, $actor->id, [
            'status' => 'in_transit', 'expected_status' => 'scheduled',
        ]);
        try {
            $service->transition($delivery->public_id, $actor->id, [
                'status' => 'delivered', 'expected_status' => 'scheduled',
            ]);
            $this->fail('A stale delivery action must be rejected.');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }
        $this->assertSame(2, $events->count());
        $result = $service->transition($delivery->public_id, $actor->id, [
            'status' => 'delivered', 'expected_status' => 'in_transit',
        ]);
        $this->assertSame('delivered', $result->status);
        $this->assertNotNull($result->completed_at);
        $service->transition($delivery->public_id, $actor->id, [
            'status' => 'delivered', 'expected_status' => 'in_transit',
        ]);
        $this->assertSame(3, $events->count());
    }
}
