<?php

namespace Tests\Feature;

use App\Modules\Commerce\Payments\TransferPresenter;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TransferApiSecurityTest extends TestCase
{
    public function test_admin_routes_require_full_security(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) =>
                str_contains(
                    $route->uri(),
                    'admin/finance/transfers'
                )
            );

        $this->assertCount(4, $routes);

        foreach ($routes as $route) {
            $middleware = $route->gatherMiddleware();

            foreach ([
                'auth:web',
                'session.security',
                'account.active',
                'admin.2fa',
                'role:super_admin',
            ] as $required) {
                $this->assertContains($required, $middleware);
            }
        }
    }

    public function test_customer_routes_require_authentication(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) =>
                str_contains(
                    $route->uri(),
                    'marketplace/transfers'
                )
            );

        $this->assertCount(3, $routes);

        foreach ($routes as $route) {
            $this->assertContains(
                'auth:web',
                $route->gatherMiddleware()
            );

            $this->assertContains(
                'account.active',
                $route->gatherMiddleware()
            );
        }
    }

    private function record(): object
    {
        return (object) [
            'public_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
            'provider' => 'cliq',
            'amount_minor' => 12500,
            'currency' => 'JOD',
            'status' => 'submitted',
            'submitted_at' => '2026-12-07 12:00:00',
            'reviewed_at' => null,
            'reconciled_at' => null,
            'reference' => 'REF-123456',
            'receiving_account_id' => 'internal-account',
            'statement_reference' => null,
            'review_notes' => 'Internal review',
            'reference_fingerprint' => 'private-hash',
            'user_id' => 100,
        ];
    }

    public function test_customer_response_hides_internal_fields(): void
    {
        $result = (new TransferPresenter())->present(
            $this->record()
        );

        $this->assertArrayNotHasKey(
            'reference_fingerprint',
            $result
        );

        $this->assertArrayNotHasKey(
            'receiving_account_id',
            $result
        );

        $this->assertArrayNotHasKey('review_notes', $result);
        $this->assertArrayNotHasKey('user_id', $result);
        $this->assertSame('12500', $result['amount_minor']);
    }

    public function test_admin_response_contains_review_fields(): void
    {
        $result = (new TransferPresenter())->present(
            $this->record(),
            true
        );

        $this->assertSame(
            'REF-123456',
            $result['reference']
        );

        $this->assertSame(
            'Internal review',
            $result['review_notes']
        );

        $this->assertArrayNotHasKey(
            'reference_fingerprint',
            $result
        );
    }

    public function test_transfer_review_service_is_resolvable(): void
    {
        $this->assertInstanceOf(
            \App\Modules\Commerce\Payments\TransferReviewService::class,
            app(
                \App\Modules\Commerce\Payments\TransferReviewService::class
            )
        );
    }
}