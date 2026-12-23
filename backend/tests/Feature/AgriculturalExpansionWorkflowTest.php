<?php

namespace Tests\Feature;

use App\Modules\Agriculture\Services\AgriculturalExpansionPack;
use App\Modules\Agriculture\Services\AgriculturalReviewService;
use App\Modules\Agriculture\Services\PlantHealthPackService;
use App\Modules\Agriculture\Services\CuratedPlantImageService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesAuthenticationTestData;
use Tests\TestCase;

class AgriculturalExpansionWorkflowTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesAuthenticationTestData;

    private function host(): object
    {
        $family = DB::table('plant_families')->insertGetId([
            'public_id' => (string) Str::ulid(), 'scientific_name' => 'Fixture '.Str::random(12),
            'name_ar' => 'Test', 'name_en' => 'Test', 'is_active' => true,
        ]);
        $id = DB::table('plant_species')->insertGetId([
            'public_id' => (string) Str::ulid(), 'plant_family_id' => $family,
            'scientific_name' => 'Fixture '.Str::random(12), 'slug' => 'fixture-'.Str::lower(Str::random(12)),
            'name_ar' => 'Test', 'name_en' => 'Test', 'plant_type' => 'vegetable',
            'publication_status' => 'draft', 'is_active' => true,
        ]);
        return DB::table('plant_species')->where('id', $id)->first();
    }

    private function fixture(array $hosts): array
    {
        $service = app(PlantHealthPackService::class);
        $pack = $service->load();
        $row = $pack['conditions'][0];
        $token = Str::lower(Str::random(12));
        $row['slug'] = 'fixture-'.$token;
        $row['scientific_name'] = 'Fixture pathogen '.$token;
        $row['name_en'] = 'Fixture '.$token;
        $row['name_ar'] = 'Fixture '.$token;
        $row['source']['url'] = 'https://extension.umn.edu/fixture-'.$token;
        $row['source']['title'] = 'Fixture reference '.$token;
        $row['source']['accessed_on'] = now()->subDay()->toDateString();
        $row['hosts'] = $hosts;
        return ['version' => 'test-fixture', 'conditions' => [$row]];
    }

    public function test_real_pack_preview_has_seven_plants_and_eight_scoped_health_conditions(): void
    {
        $before = DB::table('plant_health_conditions')->count();
        $report = app(AgriculturalExpansionPack::class)->report();
        $this->assertCount(7, $report['plants']['rows']);
        $this->assertCount(8, $report['health']['rows']);
        $conditions = collect($report['health']['rows'])->keyBy('slug');
        $this->assertSame('other', $conditions['cucurbit-downy-mildew']['condition_type']);
        $this->assertSame('other', $conditions['solanaceae-late-blight']['condition_type']);
        $this->assertSame($before, DB::table('plant_health_conditions')->count());
    }

    public function test_health_import_links_exact_hosts_pending_reference_and_is_repeat_safe(): void
    {
        $one = $this->host();
        $two = $this->host();
        $pack = $this->fixture([$one->scientific_name, $two->scientific_name]);
        $service = app(PlantHealthPackService::class);
        $first = $service->apply($pack);
        $this->assertSame(1, $first['inserted']['plant_health_conditions']);
        $this->assertSame(2, $first['inserted']['plant_health_condition_species']);
        $this->assertSame(1, $first['inserted']['scientific_sources']);
        $this->assertSame(1, $first['inserted']['agricultural_citations']);
        $record = DB::table('plant_health_conditions')->where('slug', $pack['conditions'][0]['slug'])->first();
        $this->assertSame('draft', $record->publication_status);
        $this->assertDatabaseHas('plant_health_condition_species', ['plant_health_condition_id' => $record->id, 'plant_species_id' => $one->id]);
        $this->assertDatabaseHas('plant_health_condition_species', ['plant_health_condition_id' => $record->id, 'plant_species_id' => $two->id]);
        $source = DB::table('scientific_sources')->where('url', $pack['conditions'][0]['source']['url'])->first();
        $this->assertSame('pending', $source->verification_status);
        $this->assertDatabaseHas('agricultural_citations', ['scientific_source_id' => $source->id, 'citable_type' => 'plant_health_conditions', 'citable_id' => $record->id]);
        $second = $service->apply($pack);
        $this->assertSame(0, array_sum($second['inserted']));
        $this->assertSame('existing', $second['skipped'][0]['reason']);
        $this->assertSame(2, $service->report($pack)['rows'][0]['linked_hosts']);
        $actor = $this->createAuthenticationUser();
        try {
            app(AgriculturalReviewService::class)->publish('conditions', $record->public_id, $actor->id);
            $this->fail('Published an unverified condition');
        } catch (ValidationException) {
            $this->assertDatabaseHas('plant_health_conditions', ['id' => $record->id, 'publication_status' => 'draft']);
        }
    }

    public function test_missing_or_inactive_host_does_not_create_orphan_records(): void
    {
        $host = $this->host();
        DB::table('plant_species')->where('id', $host->id)->update(['is_active' => false]);
        $pack = $this->fixture([$host->scientific_name]);
        $service = app(PlantHealthPackService::class);
        $result = $service->apply($pack);
        $this->assertSame(0, array_sum($result['inserted']));
        $this->assertSame('host_unavailable', $result['skipped'][0]['reason']);
        $this->assertDatabaseMissing('scientific_sources', ['url' => $pack['conditions'][0]['source']['url']]);
    }

    public function test_existing_identity_conflict_never_overwrites_content(): void
    {
        $host = $this->host();
        $pack = $this->fixture([$host->scientific_name]);
        $service = app(PlantHealthPackService::class);
        $service->apply($pack);
        $row = $pack['conditions'][0];
        DB::table('plant_health_conditions')->where('slug', $row['slug'])->update(['name_en' => 'Human-reviewed name']);
        $result = $service->apply($pack);
        $this->assertSame(0, array_sum($result['inserted']));
        $this->assertSame('possible_existing', $result['skipped'][0]['reason']);
        $this->assertDatabaseHas('plant_health_conditions', ['slug' => $row['slug'], 'name_en' => 'Human-reviewed name']);
    }

    public function test_unapproved_source_fails_before_writes(): void
    {
        $host = $this->host();
        $pack = $this->fixture([$host->scientific_name]);
        $pack['conditions'][0]['source']['url'] = 'https://example.org/unapproved';
        $this->expectException(ValidationException::class);
        app(PlantHealthPackService::class)->apply($pack);
    }

    public function test_protected_expansion_route_keeps_admin_guards(): void
    {
        $route = app('router')->getRoutes()->getByName('api.v1.admin.agriculture.expansion-pack');
        $this->assertNotNull($route);
        $this->assertSame('api/v1/admin/agriculture/expansion-pack', $route->uri());
        $this->assertContains('GET', $route->methods());
        $this->assertNotContains('POST', $route->methods());
        foreach (['auth:web', 'session.security', 'account.active', 'admin.2fa', 'role:super_admin', 'permission:agriculture.view'] as $guard) {
            $this->assertContains($guard, $route->gatherMiddleware());
        }
    }

    public function test_media_source_throttle_blocks_further_remote_requests(): void
    {
        Storage::fake('local');
        $service = app(CuratedPlantImageService::class);
        $rows = $service->manifest();
        Http::preventStrayRequests();
        Http::fake([$rows[0]['download_url'] => Http::response('rate limited', 429, ['Retry-After' => '60'])]);
        foreach ([$rows[0]['key'], $rows[1]['key']] as $key) {
            try {
                $service->cache($key);
                $this->fail('Expected source cooldown');
            } catch (\RuntimeException $error) {
                $this->assertSame(429, $error->getCode());
            }
        }
        Http::assertSentCount(1);
        $this->assertFalse($service->cached($rows[0]['key']));
    }
}
