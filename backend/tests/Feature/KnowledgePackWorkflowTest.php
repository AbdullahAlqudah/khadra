<?php

namespace Tests\Feature;

use App\Modules\Agriculture\Services\AgriculturalReviewService;
use App\Modules\Agriculture\Services\KnowledgePackService;
use App\Modules\Agriculture\Services\PublicEncyclopediaService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesAuthenticationTestData;
use Tests\TestCase;

class KnowledgePackWorkflowTest extends TestCase
{
    use DatabaseTransactions, CreatesAuthenticationTestData;

    private function fixture(): array
    {
        $pack = app(KnowledgePackService::class)->load();
        $row = $pack['plants'][0];
        $key = Str::lower(Str::random(16));
        $row['scientific_name'] = 'Fixture '.$key;
        $row['slug'] = 'fixture-'.$key;
        $row['source']['url'] = 'https://extension.umn.edu/fixture-'.$key;
        $row['family']['scientific_name'] = 'Fixturefamily '.$key;
        return ['version'=>'test-only','plants'=>[$row]];
    }

    public function test_full_research_pack_has_twelve_validated_candidates(): void
    {
        $service = app(KnowledgePackService::class);
        $report = $service->report();
        $this->assertCount(12, $report['rows']);
        $this->assertCount(12, array_unique(array_column($report['rows'], 'scientific_name')));
        $this->assertCount(11, array_filter($report['rows'], fn ($r) => $r['profile_in_pack']));
        $this->assertCount(8, array_filter($report['rows'], fn ($r) => $r['irrigation_in_pack']));
    }

    public function test_real_pack_import_has_exact_insert_counts_and_is_repeat_safe(): void
    {
        $service = app(KnowledgePackService::class);
        $pack = $service->load();
        $before = [];
        foreach (KnowledgePackService::TABLES as $table) {
            $before[$table] = DB::table($table)->count();
        }
        $first = $service->apply($pack);
        foreach ($before as $table => $count) {
            $this->assertSame($count + $first['inserted'][$table], DB::table($table)->count());
        }
        $this->assertSame(0, array_sum($service->apply($pack)['inserted']));
    }

    public function test_import_is_atomic_idempotent_and_does_not_publish(): void
    {
        $service = app(KnowledgePackService::class);
        $pack = $this->fixture();
        $this->assertSame('new', $service->report($pack)['rows'][0]['status']);
        $result = $service->apply($pack);
        $this->assertSame(1, $result['inserted']['plant_species']);
        $this->assertSame(1, $result['inserted']['scientific_sources']);
        $this->assertSame(1, $result['inserted']['plant_growing_profiles']);
        $this->assertSame(1, $result['inserted']['plant_irrigation_profiles']);
        $this->assertSame(3, $result['inserted']['agricultural_citations']);
        $species = DB::table('plant_species')->where('slug',$pack['plants'][0]['slug'])->first();
        $source = DB::table('scientific_sources')->where('url',$pack['plants'][0]['source']['url'])->first();
        $profile = DB::table('plant_growing_profiles')->where('plant_species_id',$species->id)->first();
        $irrigation = DB::table('plant_irrigation_profiles')->where('plant_growing_profile_id',$profile->id)->first();
        $this->assertSame('draft', $species->publication_status);
        $this->assertSame('pending', $source->verification_status);
        $this->assertSame('draft', $profile->publication_status);
        $this->assertSame('draft', $irrigation->publication_status);
        $this->assertNull($irrigation->water_min_mm_per_day);
        $this->assertNull($irrigation->water_max_mm_per_day);
        $this->assertFalse(app(PublicEncyclopediaService::class)->speciesQuery()->where('p.id',$species->id)->exists());
        $this->assertTrue($service->report($pack)['rows'][0]['reference_linked']);
        $again = $service->apply($pack);
        $this->assertSame(0, array_sum($again['inserted']));
        $pack['plants'][0]['description_en'] = 'Changed input must not replace existing content';
        $this->assertSame(0, array_sum($service->apply($pack)['inserted']));
        $this->assertSame($species->description_en, DB::table('plant_species')->where('id',$species->id)->value('description_en'));
    }

    public function test_review_service_requires_human_verification_and_parent_publication(): void
    {
        $service = app(KnowledgePackService::class);
        $pack = $this->fixture();
        $service->apply($pack);
        $species = DB::table('plant_species')->where('slug',$pack['plants'][0]['slug'])->first();
        $source = DB::table('scientific_sources')->where('url',$pack['plants'][0]['source']['url'])->first();
        $profile = DB::table('plant_growing_profiles')->where('plant_species_id',$species->id)->first();
        $actor = $this->createAuthenticationUser();
        $review = app(AgriculturalReviewService::class);
        try {
            $review->publish('species',$species->public_id,$actor->id);
            $this->fail('Pending reference must prevent publication');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('publication_status',$exception->errors());
        }
        $review->verifySource($source->public_id,$actor->id);
        try {
            $review->publish('growing-profiles',$profile->public_id,$actor->id);
            $this->fail('Draft parent species must block profile publication');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('publication_status',$exception->errors());
        }
        $review->publish('species',$species->public_id,$actor->id);
        $this->assertTrue(app(PublicEncyclopediaService::class)->speciesQuery()->where('p.id',$species->id)->exists());
        $this->assertSame('published',$review->publish('growing-profiles',$profile->public_id,$actor->id)->publication_status);
    }

    public function test_invalid_pack_is_rejected_without_partial_inserts(): void
    {
        $service = app(KnowledgePackService::class);
        $pack = $this->fixture();
        $bad = $this->fixture()['plants'][0];
        $bad['profile']['soil_ph_min'] = 8;
        $bad['profile']['soil_ph_max'] = 6;
        $pack['plants'][] = $bad;
        try {
            $service->apply($pack);
            $this->fail('Invalid pH was accepted');
        } catch (ValidationException) {
            $this->assertFalse(DB::table('plant_species')->where('slug',$pack['plants'][0]['slug'])->exists());
        }
    }

    public function test_future_access_date_is_rejected_without_writing(): void
    {
        $pack = $this->fixture();
        $pack['plants'][0]['source']['accessed_on'] = now()->addDays(2)->toDateString();
        try {
            app(KnowledgePackService::class)->apply($pack);
            $this->fail('Future reference access date accepted');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('plants.0.source.accessed_on', $exception->errors());
            $this->assertFalse(DB::table('plant_species')->where('slug', $pack['plants'][0]['slug'])->exists());
        }
    }

    public function test_same_slug_different_identity_is_preserved(): void
    {
        $service = app(KnowledgePackService::class);
        $pack = $this->fixture();
        $service->apply($pack);
        $pack['plants'][0]['scientific_name'] = 'Different fixture '.Str::random(10);
        $response = $service->apply($pack);
        $this->assertSame(0,array_sum($response['inserted']));
        $this->assertSame('identity_conflict',$response['skipped'][0]['reason']);
    }

    public function test_admin_pack_route_has_existing_2fa_and_permission(): void
    {
        $route = app('router')->getRoutes()->getByName('api.v1.admin.agriculture.knowledge-pack');
        $this->assertNotNull($route);
        $this->assertContains('GET', $route->methods());
        $this->assertNotContains('POST', $route->methods());
        $this->assertSame('api/v1/admin/agriculture/knowledge-pack', $route->uri());
        foreach (['auth:web','session.security','account.active','admin.2fa','role:super_admin','permission:agriculture.view'] as $middleware) {
            $this->assertContains($middleware,$route->gatherMiddleware());
        }
    }
}
