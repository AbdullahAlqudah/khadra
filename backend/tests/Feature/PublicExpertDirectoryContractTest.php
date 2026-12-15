<?php

namespace Tests\Feature;

use App\Modules\Identity\Verification\Services\PublicExpertDirectoryService;
use Mockery;
use Tests\TestCase;

class PublicExpertDirectoryContractTest extends TestCase
{
    public function test_guest_can_access_directory(): void
    {
        $directory = Mockery::mock(PublicExpertDirectoryService::class);

        $directory->shouldReceive('index')
            ->once()
            ->with([])
            ->andReturn([
                'data' => [],
                'current_page' => 1,
                'last_page' => 1,
                'total' => 0,
            ]);

        $this->app->instance(
            PublicExpertDirectoryService::class,
            $directory
        );

        $this->getJson('/api/v1/public/experts')
            ->assertOk()
            ->assertJsonPath('data.total', 0);
    }

    public function test_invalid_consultation_mode_is_rejected(): void
    {
        $this->getJson('/api/v1/public/experts?consultation=invalid')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('consultation');
    }

    public function test_page_size_is_bounded(): void
    {
        $this->getJson('/api/v1/public/experts?per_page=1000')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
    }

    public function test_invalid_public_id_is_rejected(): void
    {
        $this->getJson('/api/v1/public/experts/123')
            ->assertNotFound();
    }

    public function test_search_length_is_bounded(): void
    {
        $this->getJson(
            '/api/v1/public/experts?search=' . str_repeat('a', 101)
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('search');
    }
}