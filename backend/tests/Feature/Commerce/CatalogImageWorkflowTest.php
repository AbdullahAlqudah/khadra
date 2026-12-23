<?php

namespace Tests\Feature\Commerce;

use App\Modules\Commerce\Services\CatalogImageService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesAuthenticationTestData;
use Tests\TestCase;

class CatalogImageWorkflowTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesAuthenticationTestData;

    private function product(): object
    {
        $category = DB::table('product_categories')->insertGetId([
            'public_id' => (string) Str::ulid(), 'slug' => 'test-'.Str::lower(Str::random(12)),
            'name_ar' => 'Category', 'name_en' => 'Category', 'is_active' => true,
        ]);
        $id = DB::table('products')->insertGetId([
            'public_id' => (string) Str::ulid(), 'slug' => 'test-'.Str::lower(Str::random(12)),
            'name_ar' => 'Product', 'name_en' => 'Product',
            'product_category_id' => $category, 'status' => 'published',
        ]);
        $unit = DB::table('units')->where('is_active', true)->value('id');
        $this->assertNotNull($unit);
        DB::table('product_variants')->insert([
            'public_id' => (string) Str::ulid(), 'product_id' => $id,
            'sku' => 'TEST-'.Str::random(12), 'name_ar' => 'Variant', 'name_en' => 'Variant',
            'unit_id' => $unit, 'is_active' => true,
        ]);
        return DB::table('products')->where('id', $id)->first();
    }

    public function test_draft_publish_cover_hide_and_parent_visibility(): void
    {
        Storage::fake('catalog_media');
        $product = $this->product();
        $actor = $this->createAuthenticationUser();
        $media = app(CatalogImageService::class);
        $fields = ['alt_ar' => 'Product', 'alt_en' => 'Product', 'credit' => 'Test photographer', 'rights' => 'Test fixture'];
        $first = $media->upload('product', $product->public_id, $actor->id, UploadedFile::fake()->image('test.png', 600, 400), $fields);
        $id = $first['public_id'];
        $url = "/api/v1/catalog/media/$id/display";
        $this->assertSame('draft', $first['status']);
        $this->assertArrayNotHasKey('url', $first);
        Storage::disk('catalog_media')->assertExists("$id/thumb.webp");
        $this->get($url)->assertNotFound();
        $this->getJson("/api/v1/catalog/products/$product->slug")->assertOk()->assertJsonCount(0, 'data.images');
        try {
            $media->change('product', $product->public_id, $id, $actor->id, 'publish', false);
            $this->fail('Publication without acknowledgement');
        } catch (ValidationException) {
            $this->assertDatabaseHas('catalog_images', ['public_id' => $id, 'status' => 'draft']);
        }
        $media->change('product', $product->public_id, $id, $actor->id, 'publish', true);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->getJson("/api/v1/catalog/products/$product->slug")->assertOk()->assertJsonPath('data.images.0.public_id', $id);
        $second = $media->upload('product', $product->public_id, $actor->id, UploadedFile::fake()->image('second.png', 400, 400), $fields);
        $media->change('product', $product->public_id, $second['public_id'], $actor->id, 'publish', true);
        $media->change('product', $product->public_id, $id, $actor->id, 'cover', false);
        $media->change('product', $product->public_id, $second['public_id'], $actor->id, 'cover', false);
        $this->assertSame(1, DB::table('catalog_images')->where('product_id', $product->id)->where('is_primary', true)->count());
        $this->getJson("/api/v1/catalog/products/$product->slug")->assertJsonPath('data.images.0.public_id', $second['public_id']);
        $media->change('product', $product->public_id, $id, $actor->id, 'hide', false);
        $this->get($url)->assertNotFound();
        DB::table('products')->where('id', $product->id)->update(['status' => 'draft']);
        $this->get('/api/v1/catalog/media/'.$second['public_id'].'/thumb')->assertNotFound();
    }

    public function test_plant_media_requires_verified_scientific_publication(): void
    {
        Storage::fake('catalog_media');
        $actor = $this->createAuthenticationUser();
        $family = DB::table('plant_families')->insertGetId([
            'public_id' => (string) Str::ulid(), 'scientific_name' => 'Test '.Str::random(12),
            'name_ar' => 'Test', 'name_en' => 'Test', 'is_active' => true,
        ]);
        $publicId = (string) Str::ulid();
        $plant = DB::table('plant_species')->insertGetId([
            'public_id' => $publicId, 'plant_family_id' => $family,
            'scientific_name' => 'Test '.Str::random(12), 'slug' => 'test-'.Str::lower(Str::random(12)),
            'name_ar' => 'Plant', 'name_en' => 'Plant', 'plant_type' => 'tree',
            'publication_status' => 'published', 'is_active' => true,
        ]);
        $media = app(CatalogImageService::class);
        $row = $media->upload('plant', $publicId, $actor->id,
            UploadedFile::fake()->image('plant.png', 240, 240),
            ['alt_ar' => 'Plant', 'alt_en' => 'Plant', 'credit' => 'Test', 'rights' => 'Test']);
        $media->change('plant', $publicId, $row['public_id'], $actor->id, 'publish', true);
        $url = '/api/v1/catalog/media/'.$row['public_id'].'/thumb';
        $this->get($url)->assertNotFound();
        $source = DB::table('scientific_sources')->insertGetId([
            'public_id' => (string) Str::ulid(), 'title' => 'Test citation',
            'source_type' => 'book', 'verification_status' => 'verified',
        ]);
        DB::table('agricultural_citations')->insert([
            'scientific_source_id' => $source, 'citable_type' => 'plant_species', 'citable_id' => $plant,
        ]);
        $this->get($url)->assertOk();
        DB::table('scientific_sources')->where('id', $source)->update(['verification_status' => 'pending']);
        $this->get($url)->assertNotFound();
    }

    public function test_untrusted_upload_and_guest_management_are_denied(): void
    {
        $product = $this->product();
        $actor = $this->createAuthenticationUser();
        $base = "/api/v1/admin/catalog-media/product/$product->public_id";
        $this->getJson($base)->assertUnauthorized();
        $this->postJson($base, [])->assertUnauthorized();
        $this->expectException(ValidationException::class);
        app(CatalogImageService::class)->upload('product', $product->public_id, $actor->id,
            UploadedFile::fake()->create('forged.png', 1, 'image/png'),
            ['alt_ar' => 'Test', 'alt_en' => 'Test', 'credit' => 'Test', 'rights' => 'Test']);
    }

    public function test_images_cannot_be_changed_under_another_owner(): void
    {
        Storage::fake('catalog_media');
        $product = $this->product();
        $other = $this->product();
        $actor = $this->createAuthenticationUser();
        $media = app(CatalogImageService::class);
        $row = $media->upload('product', $product->public_id, $actor->id,
            UploadedFile::fake()->image('image.jpg', 240, 240),
            ['alt_ar' => 'Test', 'alt_en' => 'Test', 'credit' => 'Test', 'rights' => 'Test']);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);
        $media->change('product', $other->public_id, $row['public_id'], $actor->id, 'publish', true);
    }
}
