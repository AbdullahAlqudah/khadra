<?php

namespace Tests\Feature;

use App\Modules\Finance\Payments\PaymentGatewayRegistry;
use LogicException;
use Tests\TestCase;

class PaymentGatewayRegistryTest extends TestCase
{
    public function test_live_foundation_is_disabled(): void
    {
        $this->assertFalse(
            config('payment_gateways.live_enabled')
        );
    }

    public function test_all_providers_are_unavailable(): void
    {
        $registry = new PaymentGatewayRegistry();

        foreach ($registry->readiness() as $provider) {
            $this->assertFalse(
                $provider['available']
            );
        }
    }

    public function test_unknown_provider_is_unavailable(): void
    {
        $registry = new PaymentGatewayRegistry();

        $this->assertFalse(
            $registry->ready('unknown')
        );
    }

    public function test_disabled_provider_cannot_be_resolved(): void
    {
        $this->expectException(LogicException::class);

        (new PaymentGatewayRegistry())->resolve('stripe');
    }

    public function test_configuration_alone_cannot_enable_provider(): void
    {
        config([
            'payment_gateways.live_enabled' => true,
            'payment_gateways.providers.stripe.enabled' => true,
            'payment_gateways.providers.stripe.adapter_ready' => true,
        ]);

        $this->assertFalse(
            (new PaymentGatewayRegistry())->ready('stripe')
        );
    }
}