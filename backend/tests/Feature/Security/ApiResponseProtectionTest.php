<?php

namespace Tests\Feature\Security;

use App\Shared\Http\Middleware\ProtectApiResponses;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as HttpRoute;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class ApiResponseProtectionTest extends TestCase
{
    public function test_api_success_and_missing_route_are_not_cacheable(): void
    {
        $health = $this->getJson('/api/v1/health');
        $health->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Pragma', 'no-cache');
        $this->assertTrue($health->headers->hasCacheControlDirective('no-store'));

        $response = $this->getJson('/api/v1/__mega58_not_a_route');
        $response->assertNotFound()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
    }

    public function test_rendered_errors_keep_status_payload_and_retry_header(): void
    {
        Route::get('/api/v1/__mega58_throttle_probe', function () {
            abort(429, 'Please retry later.', ['Retry-After' => '7']);
        });

        $response = $this->getJson('/api/v1/__mega58_throttle_probe');
        $response->assertStatus(429)
            ->assertHeader('Retry-After', '7')
            ->assertJsonPath('message', 'Please retry later.')
            ->assertHeader('X-Frame-Options', 'DENY');
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function test_private_file_headers_are_preserved_but_storage_is_denied(): void
    {
        $request = Request::create('/api/v1/admin/example.pdf');
        $response = new Response('document', 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="example.pdf"',
            'Cache-Control' => 'public, max-age=600',
        ]);
        $actual = ProtectApiResponses::apply($request, $response);
        $this->assertSame($response, $actual);
        $this->assertSame('document', $actual->getContent());
        $this->assertSame('application/pdf', $actual->headers->get('Content-Type'));
        $this->assertSame('attachment; filename="example.pdf"', $actual->headers->get('Content-Disposition'));
        $this->assertTrue($actual->headers->hasCacheControlDirective('no-store'));
        $this->assertFalse($actual->headers->hasCacheControlDirective('public'));
    }

    public function test_only_successful_explicit_public_catalog_images_can_revalidate(): void
    {
        $request = Request::create('/api/v1/catalog/media/example/display');
        $route = (new HttpRoute(['GET'], 'api/v1/catalog/media/{image}/{size}', fn () => null))
            ->name('api.v1.catalog.media.show');
        $request->setRouteResolver(fn () => $route);
        $image = new Response('image', 200, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=3600',
        ]);
        ProtectApiResponses::apply($request, $image);
        $this->assertTrue($image->headers->hasCacheControlDirective('public'));
        $this->assertTrue($image->headers->hasCacheControlDirective('no-cache'));
        $this->assertFalse($image->headers->hasCacheControlDirective('max-age'));
        $this->assertFalse($image->headers->hasCacheControlDirective('no-store'));

        foreach ([404, 403, 429, 500] as $status) {
            $error = new Response('', $status, [
                'Content-Type' => 'image/webp', 'Cache-Control' => 'public, max-age=3600',
            ]);
            ProtectApiResponses::apply($request, $error);
            $this->assertTrue($error->headers->hasCacheControlDirective('no-store'));
        }

        $private = new Response('image', 200, [
            'Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store',
        ]);
        ProtectApiResponses::apply($request, $private);
        $this->assertTrue($private->headers->hasCacheControlDirective('no-store'));
    }

    public function test_csrf_response_is_protected_without_changing_cookie_headers(): void
    {
        $request = Request::create('/sanctum/csrf-cookie');
        $response = new Response('', 204, ['Set-Cookie' => 'XSRF-TOKEN=demo; Path=/; SameSite=Lax']);
        ProtectApiResponses::apply($request, $response);
        $this->assertSame(204, $response->getStatusCode());
        $this->assertCount(1, $response->headers->getCookies());
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function test_non_api_web_response_is_unchanged(): void
    {
        $request = Request::create('/');
        $response = new Response('page', 200, ['Cache-Control' => 'public, max-age=60']);
        $before = $response->headers->all();
        ProtectApiResponses::apply($request, $response);
        $this->assertSame($before, $response->headers->all());
    }
}
