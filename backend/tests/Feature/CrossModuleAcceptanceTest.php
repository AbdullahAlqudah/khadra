<?php

namespace Tests\Feature;

use App\Modules\ArtificialIntelligence\Services\AiBudgetService;
use App\Modules\ArtificialIntelligence\Services\AiConversationService;
use App\Modules\CRM\Services\CustomerCareService;
use App\Modules\CRM\Services\SupportWorkflowService;
use App\Modules\Equipment\Services\EquipmentAvailabilityService;
use App\Modules\Equipment\Services\EquipmentService;
use App\Modules\Garden\Services\GardenCarePlanService;
use App\Modules\Garden\Services\GardenService;
use App\Modules\Garden\Services\PlantCareService;
use App\Modules\Logistics\Services\LogisticsService;
use App\Modules\Subscriptions\Services\SubscriptionPlanGovernance;
use App\Modules\Subscriptions\Services\SubscriptionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\Support\CreatesAuthenticationTestData;
use Tests\Support\CreatesBusinessTestData;
use Tests\Support\ReadsAcceptanceReports;
use Tests\TestCase;

final class CrossModuleAcceptanceTest extends TestCase
{
    use DatabaseTransactions, CreatesAuthenticationTestData, CreatesBusinessTestData, ReadsAcceptanceReports;

    private function expectStatus(int $status, callable $action): void
    {
        try {
            $action();
            $this->fail('Expected HTTP '.$status);
        } catch (HttpExceptionInterface $exception) {
            $this->assertSame($status, $exception->getStatusCode());
        }
    }

    public function test_support_lifecycle_updates_report_and_private_inbox_without_double_counting(): void
    {
        $before = $this->acceptanceReport('after_sales');
        $customer = $this->createTestUser();
        $other = $this->createTestUser();
        $staff = $this->createTestUser();
        $staff->assignRole(Role::findOrCreate('super_admin', 'web'));
        $care = app(CustomerCareService::class);
        $inbox = app(SupportWorkflowService::class);
        $marker = 'Private acceptance case '.Str::ulid();
        $input = [
            'category' => 'order', 'subject' => $marker, 'message' => 'Question',
            'request_key' => (string) Str::uuid(),
        ];
        $ticket = $care->createTicket($customer->id, $input);
        $this->assertSame($ticket->id, $care->createTicket($customer->id, $input)->id);
        $open = $this->acceptanceReport('after_sales');
        $this->assertAcceptanceDelta($before, $open, 'metrics', 'tickets_created', 1);
        $this->assertAcceptanceDelta($before, $open, 'queues', 'open_tickets', 1);
        $this->expectStatus(404, fn () => $care->ticket($ticket->public_id, $other->id));
        $this->assertSame(0, $inbox->inbox($other->id, false, [])['unread_count']);

        $care->transition('tickets', $ticket->public_id, $staff->id, [
            'status' => 'in_progress', 'expected_status' => 'open',
        ]);
        $care->reply($ticket->public_id, $staff->id, [
            'message' => 'Internal acceptance analysis', 'is_internal' => true,
            'request_key' => (string) Str::uuid(),
        ], true);
        $care->transition('tickets', $ticket->public_id, $staff->id, [
            'status' => 'resolved', 'expected_status' => 'in_progress',
        ]);
        $care->transition('tickets', $ticket->public_id, $staff->id, [
            'status' => 'closed', 'expected_status' => 'resolved',
        ]);
        $closed = $this->acceptanceReport('after_sales');
        $this->assertAcceptanceDelta($before, $closed, 'metrics', 'tickets_created', 1);
        $this->assertAcceptanceDelta($before, $closed, 'metrics', 'tickets_closed', 1);
        $this->assertAcceptanceDelta($before, $closed, 'queues', 'open_tickets', 0);

        $messages = $care->ticket($ticket->public_id, $customer->id)['messages'];
        $this->assertSame(1, $messages->total());
        $notices = $inbox->inbox($customer->id, false, []);
        $this->assertSame(4, $notices['unread_count']);
        $closure = collect($notices['notifications']->items())->firstWhere('status', 'closed');
        $this->assertNotNull($closure);
        $this->assertSame($ticket->public_id, $closure['ticket']);
        $inbox->markRead($customer->id, false, $closure['id']);
        $this->assertSame(3, $inbox->inbox($customer->id, false, [])['unread_count']);
        $this->assertStringNotContainsString($marker, json_encode($closed, JSON_THROW_ON_ERROR));
    }

    public function test_free_subscription_snapshot_drives_real_admission_and_aggregate_ai_usage(): void
    {
        Http::preventStrayRequests();
        Http::fake(['api.openai.com/*' => Http::response([
            'choices' => [['message' => ['content' => 'Check light and soil moisture.'], 'finish_reason' => 'stop']],
            'usage' => ['prompt_tokens' => 35, 'completion_tokens' => 12, 'total_tokens' => 47],
        ])]);
        config([
            'khadra-ai.enabled' => true, 'khadra-ai.provider' => 'openai',
            'khadra-ai.api_key' => 'test-only-key', 'khadra-ai.model' => 'test-chat',
        ]);
        $before = $this->acceptanceReport('digital');
        $actor = $this->createTestUser();
        $customer = $this->createAuthenticationUser();
        $currency = DB::table('currencies')->where('is_active', true)->first();
        $this->assertNotNull($currency);
        $subscriptions = app(SubscriptionService::class);
        $plan = $subscriptions->createPlan([
            'code' => 'acceptance-'.Str::ulid(), 'name_ar' => 'Test plan', 'name_en' => 'Test plan',
            'currency_id' => $currency->id, 'price_minor' => 0,
            'billing_interval' => 'monthly', 'is_active' => true,
        ], $actor->id);
        $subscriptions->setFeature($plan->public_id, ['feature_code' => 'ai_chat', 'feature_limit' => 1], $actor->id);
        $revision = app(SubscriptionPlanGovernance::class)->current(DB::table('subscription_plans')->find($plan->id));
        $request = $subscriptions->requestPlan($customer->id, [
            'plan' => $plan->public_id, 'request_key' => (string) Str::uuid(), 'plan_revision' => $revision['revision'],
        ]);
        $this->assertSame('pending', $request->status);
        $budget = app(AiBudgetService::class);
        $this->assertFalse($budget->allowance($customer->id)['chat']['subscription_feature']);
        $subscriptions->activateFree($request->public_id, $actor->id);
        $this->assertTrue($budget->allowance($customer->id)['chat']['subscription_feature']);
        $this->assertSame(1, $budget->allowance($customer->id)['chat']['remaining']);

        // A subsequent edit affects future subscribers, not the active snapshot.
        $subscriptions->setFeature($plan->public_id, ['feature_code' => 'ai_chat', 'feature_limit' => 9], $actor->id);
        $this->assertSame(1, $budget->allowance($customer->id)['chat']['remaining']);
        $chat = app(AiConversationService::class);
        $conversation = $chat->create($customer->id, ['title' => 'Acceptance', 'language' => 'en']);
        $prompt = [
            'message' => 'How does basil grow?', 'request_key' => (string) Str::uuid(),
            'consent' => true, 'confirmed_provider' => 'openai', 'consent_version' => AiBudgetService::CHAT_CONSENT_VERSION,
        ];
        $answer = $chat->send($customer->id, $conversation->public_id, $prompt);
        $replay = $chat->send($customer->id, $conversation->public_id, $prompt);
        $this->assertSame($answer['assistant_message']->id, $replay['assistant_message']->id);
        $this->assertSame(0, $budget->allowance($customer->id)['chat']['remaining']);
        $this->expectStatus(429, fn () => $chat->send($customer->id, $conversation->public_id, [
            ...$prompt, 'request_key' => (string) Str::uuid(),
        ]));
        Http::assertSentCount(1);
        $this->assertSame(1, DB::table('ai_chat_attempts')->where('user_id', $customer->id)->count());
        $this->assertSame(2, DB::table('ai_usage_logs')->where('user_id', $customer->id)->count());
        $after = $this->acceptanceReport('digital');
        $this->assertAcceptanceDelta($before, $after, 'metrics', 'subscription_starts', 1);
        // The report measures log rows (started + completed), not unique requests.
        $this->assertAcceptanceDelta($before, $after, 'metrics', 'ai_usage_records', 2);
        $this->assertStringNotContainsString($prompt['message'], json_encode($after, JSON_THROW_ON_ERROR));
    }

    public function test_verified_plant_adoption_and_completed_task_update_digital_report_once(): void
    {
        $before = $this->acceptanceReport('digital');
        $actor = $this->createAuthenticationUser();
        $code = Str::lower(Str::random(12));
        $family = DB::table('plant_families')->insertGetId([
            'public_id' => (string) Str::ulid(), 'scientific_name' => 'Family '.$code,
            'name_ar' => 'Test family', 'name_en' => 'Test family', 'is_active' => true,
        ]);
        $species = DB::table('plant_species')->insertGetId([
            'public_id' => (string) Str::ulid(), 'plant_family_id' => $family,
            'scientific_name' => 'Specimen '.$code, 'slug' => 'test-'.$code,
            'name_ar' => 'Test plant', 'name_en' => 'Test plant', 'plant_type' => 'tree',
            'publication_status' => 'published', 'is_active' => true,
        ]);
        $profile = DB::table('plant_growing_profiles')->insertGetId([
            'public_id' => (string) Str::ulid(), 'plant_species_id' => $species,
            'growing_environment' => 'hydroponic', 'publication_status' => 'published',
            'temperature_min_c' => 18, 'temperature_max_c' => 28, 'soil_ph_min' => 5.5, 'soil_ph_max' => 7.5,
        ]);
        $source = DB::table('scientific_sources')->insertGetId([
            'public_id' => (string) Str::ulid(), 'title' => 'Acceptance reference',
            'source_type' => 'book', 'verification_status' => 'verified',
        ]);
        foreach (['plant_species' => $species, 'plant_growing_profiles' => $profile] as $type => $id) {
            DB::table('agricultural_citations')->insert([
                'scientific_source_id' => $source, 'citable_type' => $type, 'citable_id' => $id,
            ]);
        }
        $garden = app(GardenService::class)->createGarden($actor->id, [
            'name' => 'Acceptance garden', 'environment' => 'hydroponic',
        ]);
        $input = [
            'species_public_id' => DB::table('plant_species')->where('id', $species)->value('public_id'),
            'request_key' => (string) Str::uuid(), 'quantity' => 2,
            'start_on' => now()->toDateString(), 'language' => 'en',
        ];
        $plans = app(GardenCarePlanService::class);
        $plan = $plans->adopt($actor->id, $garden->public_id, $input);
        $this->assertSame($plan['public_id'], $plans->adopt($actor->id, $garden->public_id, $input)['public_id']);
        $plant = $garden->plants()->firstOrFail();
        $tasks = app(PlantCareService::class);
        $task = $plan['tasks'][0]->public_id;
        $tasks->completeTask($actor->id, $plant->public_id, $task);
        $tasks->completeTask($actor->id, $plant->public_id, $task);
        $this->assertSame(3, $plant->tasks()->count());
        $after = $this->acceptanceReport('digital');
        $this->assertAcceptanceDelta($before, $after, 'metrics', 'gardens_created', 1);
        $this->assertAcceptanceDelta($before, $after, 'metrics', 'garden_plants_added', 1);
        $this->assertAcceptanceDelta($before, $after, 'metrics', 'care_tasks_completed', 1);
    }

    public function test_equipment_return_maintenance_and_fleet_delivery_update_after_sales_metrics(): void
    {
        $before = $this->acceptanceReport('after_sales');
        $actor = $this->createTestUser();
        $organization = $this->createTestOrganization();
        $currency = DB::table('currencies')->where('is_active', true)->first();
        $this->assertNotNull($currency);
        $equipment = app(EquipmentService::class);
        $asset = $equipment->create([
            'organization_id' => $organization->id, 'currency_id' => $currency->id,
            'code' => 'TEST-'.Str::ulid(), 'name_ar' => 'Test equipment', 'name_en' => 'Test equipment',
            'equipment_type' => 'tractor', 'daily_rate_minor' => 0, 'is_rentable' => true,
        ]);
        $date = today()->toDateString();
        $availability = app(EquipmentAvailabilityService::class);
        $rental = $equipment->rent($actor->id, [
            'equipment' => $asset->public_id, 'starts_on' => $date, 'ends_on' => $date,
            'request_key' => (string) Str::uuid(),
            'quote_revision' => $availability->inspect($asset->public_id, $date, $date)['quote']['quote_revision'],
        ]);
        $equipment->rentalTransition($rental->public_id, 'confirmed', 'requested');
        $equipment->rentalTransition($rental->public_id, 'active', 'confirmed');
        $this->assertSame('returned', $equipment->rentalTransition($rental->public_id, 'returned', 'active')->status);
        $equipment->rentalTransition($rental->public_id, 'returned', 'active');

        $maintenance = $equipment->scheduleMaintenance($actor->id, [
            'equipment_id' => $asset->id, 'maintenance_type' => 'inspection',
            'description' => 'Acceptance inspection', 'scheduled_at' => now()->addDay()->toDateTimeString(),
        ]);
        $equipment->maintenanceTransition($maintenance->public_id, 'in_progress', 'scheduled');
        $equipment->maintenanceTransition($maintenance->public_id, 'completed', 'in_progress');

        $fleet = app(LogisticsService::class);
        $vehicle = $fleet->create('vehicles', [
            'organization_id' => $organization->id, 'registration_number' => 'TEST-'.Str::ulid(),
            'vehicle_type' => 'van',
        ], $actor->id);
        $driver = $fleet->create('drivers', [
            'organization_id' => $organization->id, 'user_id' => $this->createTestUser()->id,
            'license_expires_on' => today()->addYear()->toDateString(),
        ], $actor->id);
        $delivery = $fleet->create('deliveries', [
            'organization_id' => $organization->id, 'fleet_vehicle_id' => $vehicle->id,
            'fleet_driver_id' => $driver->id, 'origin' => 'Greenhouse', 'destination' => 'Warehouse',
            'scheduled_at' => now()->addDay()->toDateTimeString(),
        ], $actor->id);
        $fleet->transition($delivery->public_id, $actor->id, ['status' => 'in_transit', 'expected_status' => 'scheduled']);
        $fleet->transition($delivery->public_id, $actor->id, ['status' => 'delivered', 'expected_status' => 'in_transit']);
        $fleet->transition($delivery->public_id, $actor->id, ['status' => 'delivered', 'expected_status' => 'in_transit']);
        $this->assertSame(3, DB::table('delivery_events')->where('logistics_delivery_id', $delivery->id)->count());
        $after = $this->acceptanceReport('after_sales');
        foreach (['rentals_requested', 'rentals_returned', 'maintenance_completed', 'fleet_deliveries_completed'] as $key) {
            $this->assertAcceptanceDelta($before, $after, 'metrics', $key, 1);
        }
    }
}
