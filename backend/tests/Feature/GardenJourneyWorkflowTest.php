<?php

namespace Tests\Feature;

use App\Modules\ArtificialIntelligence\Models\AiPlantDiagnosis;
use App\Modules\Garden\Services\GardenAiHealthService;
use App\Modules\Garden\Services\GardenCarePlanService;
use App\Modules\Garden\Services\GardenService;
use App\Modules\Garden\Services\PlantCareService;
use App\Modules\Recommendations\Services\GrowingAdvisorService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\CreatesAuthenticationTestData;
use Tests\TestCase;

class GardenJourneyWorkflowTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesAuthenticationTestData;

    private function species(bool $verified = true): object
    {
        $code = Str::lower(Str::random(12));
        $family = DB::table('plant_families')->insertGetId([
            'public_id' => (string) Str::ulid(), 'scientific_name' => 'Family '.$code,
            'name_ar' => 'Test family', 'name_en' => 'Test family', 'is_active' => true,
        ]);
        $id = DB::table('plant_species')->insertGetId([
            'public_id' => (string) Str::ulid(), 'plant_family_id' => $family,
            'scientific_name' => 'Specimen '.$code, 'slug' => 'test-'.$code,
            'name_ar' => 'Test plant', 'name_en' => 'Test plant',
            'plant_type' => 'tree', 'publication_status' => 'published', 'is_active' => true,
        ]);
        $profile = DB::table('plant_growing_profiles')->insertGetId([
            'public_id' => (string) Str::ulid(), 'plant_species_id' => $id,
            'growing_environment' => 'hydroponic', 'publication_status' => 'published',
            'temperature_min_c' => 18, 'temperature_max_c' => 28,
            'soil_ph_min' => 5.5, 'soil_ph_max' => 7.5,
        ]);
        $source = DB::table('scientific_sources')->insertGetId([
            'public_id' => (string) Str::ulid(), 'title' => 'Test scientific reference',
            'source_type' => 'book', 'verification_status' => $verified ? 'verified' : 'pending',
        ]);
        foreach (['plant_species' => $id, 'plant_growing_profiles' => $profile] as $table => $target) {
            DB::table('agricultural_citations')->insert([
                'scientific_source_id' => $source, 'citable_type' => $table, 'citable_id' => $target,
            ]);
        }
        return DB::table('plant_species')->where('id', $id)->first();
    }

    private function garden(int $user, string $environment = 'hydroponic')
    {
        return app(GardenService::class)->createGarden($user, ['name' => 'Garden fixture', 'environment' => $environment]);
    }

    private function payload(object $species): array
    {
        return [
            'species_public_id' => $species->public_id, 'request_key' => (string) Str::uuid(),
            'quantity' => 2, 'start_on' => now()->toDateString(), 'language' => 'en',
        ];
    }

    public function test_adoption_creates_only_three_observation_tasks_and_is_replay_safe(): void
    {
        $actor = $this->createAuthenticationUser();
        $garden = $this->garden($actor->id);
        $species = $this->species();
        $data = $this->payload($species);
        $service = app(GardenCarePlanService::class);
        $first = $service->adopt($actor->id, $garden->public_id, $data);
        $second = $service->adopt($actor->id, $garden->public_id, $data);
        $this->assertSame($first['public_id'], $second['public_id']);
        $this->assertSame(1, $garden->plants()->count());
        $plant = $garden->plants()->firstOrFail();
        $this->assertSame((int) $species->id, (int) $plant->plant_species_id);
        $this->assertSame(2, (int) $plant->quantity);
        $this->assertCount(3, $first['tasks']);
        $this->assertSame(3, $plant->tasks()->where('task_type', 'inspection')->count());
        $this->assertSame(0, $plant->tasks()->whereNotNull('repeat_every_days')->count());
        app(PlantCareService::class)->completeTask($actor->id, $plant->public_id, $first['tasks'][0]->public_id);
        $this->assertSame('completed', $service->show($actor->id, $plant->public_id)['tasks'][0]->status);
        $this->assertSame(3, $plant->tasks()->count());
        try {
            $service->adopt($actor->id, $garden->public_id, array_replace($data, ['quantity' => 3]));
            $this->fail('Conflicting replay accepted');
        } catch (HttpException $error) {
            $this->assertSame(409, $error->getStatusCode());
        }
    }

    public function test_unverified_species_and_foreign_garden_are_rejected(): void
    {
        $owner = $this->createAuthenticationUser();
        $other = $this->createAuthenticationUser();
        $garden = $this->garden($owner->id);
        $service = app(GardenCarePlanService::class);
        try {
            $service->adopt($owner->id, $garden->public_id, $this->payload($this->species(false)));
            $this->fail('Unverified species accepted');
        } catch (HttpException $error) {
            $this->assertSame(404, $error->getStatusCode());
        }
        $this->assertSame(0, $garden->plants()->count());
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $service->adopt($other->id, $garden->public_id, $this->payload($this->species()));
    }

    public function test_saved_advisor_is_revalidated_and_environment_must_match(): void
    {
        $owner = $this->createAuthenticationUser();
        $species = $this->species();
        $session = app(GrowingAdvisorService::class)->save($owner->id, [
            'growing_environment' => 'hydroponic', 'temperature_c' => 23, 'soil_ph' => 6.5,
        ]);
        $this->assertNotNull(collect($session->recommendations)->firstWhere('public_id', $species->public_id));
        $data = $this->payload($species) + ['advisor_session_public_id' => $session->public_id];
        $service = app(GardenCarePlanService::class);
        $wrongGarden = $this->garden($owner->id, 'outdoor');
        try {
            $service->adopt($owner->id, $wrongGarden->public_id, $data);
            $this->fail('Wrong garden environment accepted');
        } catch (HttpException $error) {
            $this->assertSame(409, $error->getStatusCode());
        }
        $garden = $this->garden($owner->id);
        $plan = $service->adopt($owner->id, $garden->public_id, $data);
        $this->assertSame('advisor', $plan['source']);
        $this->assertTrue($plan['advisor_profile_current']);
        $this->assertContains('Test scientific reference', array_column($plan['evidence']['advisor']['references'], 'title'));
        $replayed = $service->adopt($owner->id, $garden->public_id, $data);
        $this->assertSame($plan['evidence']['advisor']['references'], $replayed['evidence']['advisor']['references']);
        DB::table('plant_growing_profiles')->where('plant_species_id', $species->id)->update(['publication_status' => 'draft']);
        $this->assertFalse($service->show($owner->id, $plan['plant_public_id'])['advisor_profile_current']);
        $data['request_key'] = (string) Str::uuid();
        try {
            $service->adopt($owner->id, $garden->public_id, $data);
            $this->fail('Stale recommendation accepted');
        } catch (HttpException $error) {
            $this->assertSame(409, $error->getStatusCode());
        }
        $this->assertSame(1, $garden->plants()->count());
    }

    public function test_existing_plant_plan_is_idempotent_and_species_remains_consistent(): void
    {
        $owner = $this->createAuthenticationUser();
        $garden = $this->garden($owner->id);
        $species = $this->species();
        $gardenService = app(GardenService::class);
        $plant = $gardenService->createPlant($owner->id, $garden->public_id, [
            'name' => 'Tracked', 'quantity' => 1, 'plant_species_id' => $species->id,
        ]);
        $service = app(GardenCarePlanService::class);
        $data = ['start_on' => now()->toDateString(), 'language' => 'en'];
        $plan = $service->createForPlant($owner->id, $plant->public_id, $data);
        $this->assertSame($plan['public_id'], $service->createForPlant($owner->id, $plant->public_id, $data)['public_id']);
        $this->assertSame(3, $plant->tasks()->count());
        try {
            $gardenService->updatePlant($owner->id, $plant->public_id, [
                'name' => 'Tracked', 'quantity' => 1, 'plant_species_id' => $this->species()->id,
            ]);
            $this->fail('Species changed despite plan');
        } catch (HttpException $error) {
            $this->assertSame(409, $error->getStatusCode());
        }
        $gardenService->archiveGarden($owner->id, $garden->public_id);
        $this->expectException(HttpException::class);
        $service->createForPlant($owner->id, $plant->public_id, $data);
    }

    public function test_ai_result_becomes_an_owned_preliminary_observation_only(): void
    {
        $owner = $this->createAuthenticationUser();
        $garden = $this->garden($owner->id);
        $species = $this->species();
        $g = app(GardenService::class);
        $plant = $g->createPlant($owner->id, $garden->public_id, ['name' => 'Plant A', 'quantity' => 1, 'plant_species_id' => $species->id]);
        $other = $g->createPlant($owner->id, $garden->public_id, ['name' => 'Plant B', 'quantity' => 1, 'plant_species_id' => $species->id]);
        $diagnosis = AiPlantDiagnosis::create([
            'user_id' => $owner->id, 'plant_species_id' => $species->id,
            'image_path' => $owner->id.'/'.Str::ulid().'.jpg',
            'image_mime' => 'image/jpeg', 'image_size' => 100, 'language' => 'en',
            'status' => 'completed', 'requires_expert' => true,
            'result' => ['assessment' => 'possible_issue', 'preliminary' => true],
        ]);
        DB::table('ai_diagnosis_attempts')->insert([
            'ai_plant_diagnosis_id' => $diagnosis->id, 'attempt_no' => 1,
            'provider' => 'openai', 'consent_version' => 'plant-vision-v1',
            'status' => 'completed', 'started_at' => now(), 'finished_at' => now(),
        ]);
        $service = app(GardenAiHealthService::class);
        $this->assertSame(1, $service->options($owner->id, $plant->public_id)->total());
        $payload = [
            'diagnosis_public_id' => $diagnosis->public_id, 'observed_on' => now()->toDateString(),
            'severity' => 'moderate', 'symptoms' => 'User observed yellow leaves', 'confirmed_plant' => true,
        ];
        $first = $service->attach($owner->id, $plant->public_id, $payload);
        $second = $service->attach($owner->id, $plant->public_id, $payload);
        $this->assertSame($first['record']->public_id, $second['record']->public_id);
        $this->assertNull($first['record']->plant_health_condition_id);
        $this->assertNull($first['record']->actions_taken);
        $this->assertTrue($first['preliminary']);
        $this->assertSame(1, $plant->healthLogs()->count());
        $this->assertCount(1, $service->links($owner->id, $plant->public_id));
        $this->assertSame(0, $service->options($owner->id, $plant->public_id)->total());
        try {
            $service->attach($owner->id, $other->public_id, $payload);
            $this->fail('Duplicate cross-plant link accepted');
        } catch (HttpException $error) {
            $this->assertSame(409, $error->getStatusCode());
        }
        $this->assertSame(0, $other->healthLogs()->count());
        $intruder = $this->createAuthenticationUser();
        $privateGarden = $this->garden($intruder->id);
        $privatePlant = $g->createPlant($intruder->id, $privateGarden->public_id, ['name' => 'Private plant', 'quantity' => 1, 'plant_species_id' => $species->id]);
        $this->assertSame(0, $service->options($intruder->id, $privatePlant->public_id)->total());
        try {
            $service->attach($intruder->id, $privatePlant->public_id, $payload);
            $this->fail('Another user accessed protected AI assessment');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $error) {
            $this->assertSame(AiPlantDiagnosis::class, $error->getModel());
        }
        $this->assertSame(0, $privatePlant->healthLogs()->count());
    }

    public function test_authenticated_adoption_endpoint_and_plan_history_are_scoped(): void
    {
        $owner = $this->createAuthenticationUser();
        $garden = $this->garden($owner->id);
        $species = $this->species();
        $this->configureAuthenticationRequests();
        $this->postJson('/api/v1/auth/login', $this->loginCredentials($owner))->assertOk();
        $this->actingAs($owner->fresh(), 'web');
        $url = '/api/v1/garden/gardens/'.$garden->public_id.'/adopt';
        $data = $this->payload($species);
        $row = $this->postJson($url, $data)->assertOk()->assertJsonCount(3, 'data.tasks')->json('data');
        $this->postJson($url, $data)->assertOk()->assertJsonPath('data.public_id', $row['public_id']);
        $this->getJson('/api/v1/garden/plants/'.$row['plant_public_id'].'/care-plan')->assertOk()->assertJsonPath('data.public_id', $row['public_id']);
    }
}
