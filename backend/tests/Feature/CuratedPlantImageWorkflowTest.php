<?php

namespace Tests\Feature;

use App\Modules\Agriculture\Services\CuratedPlantImageService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesAuthenticationTestData;
use Tests\TestCase;

class CuratedPlantImageWorkflowTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesAuthenticationTestData;

    private function plant(string $name = 'Phaseolus vulgaris'): object
    {
        $family = DB::table('plant_families')->insertGetId([
            'public_id' => (string) Str::ulid(), 'scientific_name' => 'Test '.Str::random(12),
            'name_ar' => 'Test', 'name_en' => 'Test', 'is_active' => true,
        ]);
        $id = DB::table('plant_species')->insertGetId([
            'public_id' => (string) Str::ulid(), 'plant_family_id' => $family,
            'scientific_name' => $name, 'slug' => 'common-bean', 'name_ar' => 'Test',
            'name_en' => 'Test', 'plant_type' => 'tree', 'publication_status' => 'draft', 'is_active' => true,
        ]);
        return DB::table('plant_species')->where('id', $id)->first();
    }

    public function test_pack_matches_the_twelve_scientific_identities(): void
    {
        $service = app(CuratedPlantImageService::class);
        $pack = json_decode(file_get_contents(database_path('knowledge/mega49.json')), true, 512, JSON_THROW_ON_ERROR);
        $expected = collect($pack['plants'])->pluck('scientific_name', 'slug')->all();
        $rows = $service->manifest();
        $this->assertCount(12, $rows);
        $this->assertSame($expected, collect($rows)->pluck('scientific_name', 'key')->all());
        foreach ($rows as $row) {
            $this->assertStringStartsWith('https://upload.wikimedia.org/wikipedia/commons/', $row['download_url']);
            $this->assertStringStartsWith('https://commons.wikimedia.org/wiki/File:', $row['source_url']);
            $this->assertLessThanOrEqual(250, strlen($row['credit']));
            $this->assertLessThanOrEqual(250, strlen($row['rights']));
            $this->assertLessThanOrEqual(12000000, $row['width'] * $row['height']);
        }
    }

    public function test_import_preserves_draft_visibility_credit_and_idempotency(): void
    {
        Storage::fake('local');
        Storage::fake('catalog_media');
        Http::preventStrayRequests();
        $service = app(CuratedPlantImageService::class);
        $plant = $this->plant();
        $actor = $this->createAuthenticationUser();
        $candidate = $service->manifest()[0];
        $photo = UploadedFile::fake()->image('fixture.jpg', $candidate['width'], $candidate['height']);
        Storage::disk('local')->put('curated-plant-images/common-bean.jpg', file_get_contents($photo->getPathname()));
        $first = $service->import('common-bean', $actor->id);
        $second = $service->import('common-bean', $actor->id);
        $this->assertTrue($first['created']);
        $this->assertFalse($second['created']);
        $this->assertSame($first['public_id'], $second['public_id']);
        $this->assertDatabaseHas('catalog_images', [
            'public_id' => $first['public_id'], 'plant_species_id' => $plant->id,
            'status' => 'draft', 'credit' => $candidate['credit'], 'rights' => $candidate['rights'],
            'is_primary' => false, 'created_by' => $actor->id,
        ]);
        $this->assertSame(1, DB::table('catalog_images')->where('plant_species_id', $plant->id)->count());
        Storage::disk('catalog_media')->assertExists($first['public_id'].'/display.webp');
        $this->get('/api/v1/catalog/media/'.$first['public_id'].'/display')->assertNotFound();
        $this->assertDatabaseHas('plant_species', ['id' => $plant->id, 'publication_status' => 'draft']);
    }

    public function test_slug_conflict_is_rejected_without_network_or_image_write(): void
    {
        Http::preventStrayRequests();
        $plant = $this->plant('Different identity');
        $actor = $this->createAuthenticationUser();
        $service = app(CuratedPlantImageService::class);
        $row = collect($service->listing())->firstWhere('key', 'common-bean');
        $this->assertSame('identity_unavailable', $row['status']);
        try {
            $service->import('common-bean', $actor->id);
            $this->fail('Identity conflict accepted');
        } catch (ValidationException) {
            $this->assertDatabaseMissing('catalog_images', ['plant_species_id' => $plant->id]);
        }
    }

    public function test_download_rejects_invalid_content_and_caches_only_matching_jpeg(): void
    {
        Storage::fake('local');
        $service = app(CuratedPlantImageService::class);
        $row = $service->manifest()[0];
        Http::preventStrayRequests();
        $photo = UploadedFile::fake()->image('fixture.jpg', $row['width'], $row['height']);
        Http::fake([$row['download_url'] => Http::sequence()
            ->push('not an image', 200, ['Content-Type' => 'image/jpeg'])
            ->push(file_get_contents($photo->getPathname()), 200, ['Content-Type' => 'image/jpeg'])]);
        try {
            $service->cache($row['key']);
            $this->fail('Invalid image cached');
        } catch (\RuntimeException) {
            Storage::disk('local')->assertMissing('curated-plant-images/common-bean.jpg');
        }
        $service->cache($row['key']);
        Storage::disk('local')->assertExists('curated-plant-images/common-bean.jpg');
        $service->cache($row['key']);
        Http::assertSentCount(2);
    }

    public function test_routes_require_existing_admin_guards_and_write_permission(): void
    {
        $base = '/api/v1/admin/catalog-media/curated-plants';
        $this->getJson($base)->assertUnauthorized();
        $this->postJson($base.'/common-bean', ['confirmed' => true])->assertUnauthorized();
        $routes = app('router')->getRoutes();
        foreach (['index' => 'agriculture.view', 'import' => 'agriculture.update'] as $name => $permission) {
            $route = $routes->getByName('api.v1.admin.catalog-media.curated-plants.'.$name);
            $this->assertNotNull($route);
            foreach (['auth:web', 'session.security', 'account.active', 'admin.2fa', 'role:super_admin', 'permission:'.$permission] as $middleware) {
                $this->assertContains($middleware, $route->gatherMiddleware());
            }
        }
        $this->assertContains('permission:agriculture.view', $routes->getByName('api.v1.admin.catalog-media.curated-plants.import')->gatherMiddleware());
    }
}
