<?php

namespace Tests\Feature;

use App\Modules\Commerce\Payments\PaymentAvailabilityService;
use App\Modules\Commerce\Payments\PaymentGatewayRegistry;
use App\Modules\Commerce\Payments\TransferSubmissionService;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PaymentAvailabilityTest extends TestCase
{
    public function test_disabled_methods_are_not_exposed(): void
    {
        config([
            'marketplace.sandbox_payments.enabled' => false,
            'khadra-payments.stripe.enabled' => false,
        ]);

        $this->assertSame(
            [],
            app(PaymentAvailabilityService::class)->methods()
        );
    }

    public function test_sandbox_is_explicitly_simulation(): void
    {
        config([
            'marketplace.sandbox_payments.enabled' => true,
            'marketplace.sandbox_payments.webhook_secret' =>
                str_repeat('a', 64),
        ]);

        $methods = app(
            PaymentAvailabilityService::class
        )->methods();

        $this->assertCount(1, $methods);
        $this->assertSame('sandbox', $methods[0]['provider']);
        $this->assertTrue($methods[0]['simulation']);
    }

    public function test_configured_stripe_is_not_yet_available(): void
    {
        config([
            'khadra-payments.stripe.enabled' => true,
            'khadra-payments.stripe.secret' => 'sk_test_example',
            'khadra-payments.stripe.webhook_secret' => 'whsec_example',
        ]);

        $registry = app(PaymentGatewayRegistry::class);

        $this->assertTrue($registry->configured('stripe'));
        $this->assertFalse($registry->enabled('stripe'));
    }

    public function test_transfer_cannot_be_started_by_config_alone(): void
    {
        config([
            'khadra-payments.cliq.enabled' => true,
            'khadra-payments.cliq.receiving_account_id' =>
                'test-account',
        ]);

        $this->expectException(ValidationException::class);

        app(TransferSubmissionService::class)->submit(
            1,
            '01ARZ3NDEKTSV4RRFFQ69G5FAV',
            [
                'provider' => 'cliq',
                'reference' => 'REF-123456',
            ]
        );
    }

    public function test_payment_methods_route_is_authenticated(): void
    {
        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($route) =>
                str_ends_with(
                    $route->uri(),
                    'marketplace/payment-methods'
                )
            );

        $this->assertNotNull($route);

        foreach ([
            'auth:web',
            'session.security',
            'account.active',
            'sensitive.no-cache',
        ] as $middleware) {
            $this->assertContains(
                $middleware,
                $route->gatherMiddleware()
            );
        }
    }

    public function test_unknown_provider_is_unavailable(): void
    {
        $this->assertFalse(
            app(PaymentAvailabilityService::class)
                ->available('unknown')
        );
    }

    public function test_wallet_is_unavailable(): void
    {
        config([
            'khadra-payments.wallet.enabled' => true,
        ]);

        $this->assertFalse(
            app(PaymentAvailabilityService::class)
                ->available('wallet')
        );
    }
}