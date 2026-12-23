<?php

namespace Tests\Feature;

use App\Modules\Equipment\Services\EquipmentAvailabilityService;
use App\Modules\Equipment\Services\EquipmentService;
use App\Modules\Equipment\Services\RentalQuote;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\CreatesBusinessTestData;
use Tests\TestCase;

final class EquipmentRentalGovernanceTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesBusinessTestData;

    private function equipment(int $rate): object
    {
        DB::table('currencies')->upsert([[
            'code' => 'JOD', 'name_ar' => 'دينار أردني', 'name_en' => 'Jordanian dinar',
            'symbol' => 'JD', 'decimal_places' => 3, 'is_active' => true,
        ]], ['code'], ['is_active']);
        $currency = DB::table('currencies')->where('code', 'JOD')->value('id');
        return app(EquipmentService::class)->create([
            'organization_id' => $this->createTestOrganization()->id,
            'currency_id' => $currency,
            'code' => 'TEST-'.Str::ulid(),
            'name_ar' => 'معدات اختبار',
            'name_en' => 'Test equipment',
            'equipment_type' => 'tractor',
            'daily_rate_minor' => $rate,
            'is_rentable' => true,
        ]);
    }

    private function assertHttpConflict(int $code, callable $action): void
    {
        try {
            $action();
            $this->fail('Expected HTTP '.$code);
        } catch (HttpException $exception) {
            $this->assertSame($code, $exception->getStatusCode());
        }
    }

    public function test_stale_price_is_rejected_and_original_quote_replays_without_repricing(): void
    {
        $equipment = $this->equipment(1250);
        $user = $this->createTestUser();
        $availability = app(EquipmentAvailabilityService::class);
        $service = app(EquipmentService::class);
        $start = today()->addDay()->toDateString();
        $end = today()->addDays(3)->toDateString();
        $report = $availability->inspect($equipment->public_id, $start, $end);
        $this->assertTrue($report['available']);
        $this->assertFalse($report['reservation_guaranteed']);
        $this->assertSame(3750, $report['quote']['total_minor']);
        $request = [
            'equipment' => $equipment->public_id, 'starts_on' => $start, 'ends_on' => $end,
            'request_key' => (string) Str::uuid(), 'quote_revision' => $report['quote']['quote_revision'],
        ];
        DB::table('agricultural_equipment')->where('id', $equipment->id)->update(['daily_rate_minor' => 2000]);
        $this->assertHttpConflict(409, fn () => $service->rent($user->id, $request));
        $this->assertDatabaseMissing('equipment_rentals', ['request_key' => $request['request_key']]);

        $request['quote_revision'] = $availability->inspect($equipment->public_id, $start, $end)['quote']['quote_revision'];
        $rental = $service->rent($user->id, $request);
        $this->assertSame(6000, (int) $rental->total_minor);
        DB::table('agricultural_equipment')->where('id', $equipment->id)->update(['daily_rate_minor' => 3000]);
        $this->assertSame($rental->public_id, $service->rent($user->id, $request)->public_id);
        $this->assertSame(6000, (int) $service->rent($user->id, $request)->total_minor);
        $this->assertHttpConflict(422, fn () => $service->rentalTransition($rental->public_id, 'confirmed', 'requested'));
    }

    public function test_confirmed_rental_blocks_overlapping_requests_and_maintenance(): void
    {
        $equipment = $this->equipment(0);
        $actor = $this->createTestUser();
        $other = $this->createTestUser();
        $service = app(EquipmentService::class);
        $availability = app(EquipmentAvailabilityService::class);
        $start = today()->addDay()->toDateString();
        $end = today()->addDays(2)->toDateString();
        $request = [
            'equipment' => $equipment->public_id, 'starts_on' => $start, 'ends_on' => $end,
            'quote_revision' => $availability->inspect($equipment->public_id, $start, $end)['quote']['quote_revision'],
        ];
        $first = $service->rent($actor->id, [...$request, 'request_key' => (string) Str::uuid()]);
        $otherRequest = $service->rent($other->id, [...$request, 'request_key' => (string) Str::uuid()]);
        $this->assertSame('confirmed', $service->rentalTransition($first->public_id, 'confirmed', 'requested')->status);
        $this->assertFalse($availability->inspect($equipment->public_id, $start, $end)['available']);
        $this->assertHttpConflict(422, fn () => $service->rent($actor->id, [...$request, 'request_key' => (string) Str::uuid()]));
        $this->assertHttpConflict(422, fn () => $service->rentalTransition($otherRequest->public_id, 'confirmed', 'requested'));
        $this->assertHttpConflict(422, fn () => $service->scheduleMaintenance($actor->id, [
            'equipment_id' => $equipment->id, 'maintenance_type' => 'inspection',
            'description' => 'Test inspection', 'scheduled_at' => $start.' 12:00:00',
        ]));
        $this->assertHttpConflict(409, fn () => $service->rentalTransition($first->public_id, 'cancelled', 'requested'));
        $this->assertSame('cancelled', $service->rentalTransition($first->public_id, 'cancelled', 'confirmed')->status);
        $this->assertTrue($availability->inspect($equipment->public_id, $start, $end)['available']);
    }

    public function test_maintenance_blocks_availability_until_completed_and_keeps_stale_guard(): void
    {
        $equipment = $this->equipment(0);
        $actor = $this->createTestUser();
        $service = app(EquipmentService::class);
        $availability = app(EquipmentAvailabilityService::class);
        $date = today()->addDays(2)->toDateString();
        $record = $service->scheduleMaintenance($actor->id, [
            'equipment_id' => $equipment->id, 'maintenance_type' => 'preventive',
            'description' => 'Test maintenance', 'scheduled_at' => $date.' 12:00:00',
        ]);
        $this->assertTrue($availability->inspect($equipment->public_id, $date, $date)['maintenance_conflict']);
        $this->assertSame('in_progress', $service->maintenanceTransition($record->public_id, 'in_progress', 'scheduled')->status);
        $this->assertHttpConflict(409, fn () => $service->maintenanceTransition($record->public_id, 'completed', 'scheduled'));
        $this->assertSame('maintenance', DB::table('agricultural_equipment')->where('id', $equipment->id)->value('status'));
        $this->assertSame('completed', $service->maintenanceTransition($record->public_id, 'completed', 'in_progress')->status);
        $this->assertTrue($availability->inspect($equipment->public_id, $date, $date)['available']);
    }

    public function test_quote_revision_covers_dates_currency_and_price(): void
    {
        $id = (string) Str::ulid();
        $quote = RentalQuote::make($id, '2026-01-01', '2026-01-02', 100, 'JOD', 3);
        $this->assertSame(200, $quote['total_minor']);
        $this->assertNotSame($quote['quote_revision'], RentalQuote::make($id, '2026-01-02', '2026-01-03', 100, 'JOD', 3)['quote_revision']);
        $this->assertNotSame($quote['quote_revision'], RentalQuote::make($id, '2026-01-01', '2026-01-02', 100, 'USD', 2)['quote_revision']);
    }

    public function test_new_warranty_routes_keep_required_middleware(): void
    {
        foreach ([
            'customer-care.warranties.order-lines' => true,
            'customer-care.claims.admin-history' => true,
            'customer-care.claims.my-history' => false,
        ] as $name => $admin) {
            $route = Route::getRoutes()->getByName('api.v1.'.$name);
            $this->assertNotNull($route);
            $this->assertEmpty(array_diff($route->methods(), ['GET', 'HEAD']));
            $required = ['auth:web', 'stateful.session', 'session.security', 'account.active', 'sensitive.no-cache'];
            if ($admin) $required = [...$required, 'admin.2fa', 'role:super_admin'];
            foreach ($required as $middleware) $this->assertContains($middleware, $route->gatherMiddleware());
        }
    }
}
