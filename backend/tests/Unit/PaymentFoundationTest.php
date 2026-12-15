<?php

namespace Tests\Unit;

use App\Modules\Commerce\Payments\PaymentAmountPolicy;
use App\Modules\Commerce\Payments\PaymentGatewayRegistry;
use App\Modules\Commerce\Payments\StripeWebhookVerifier;
use App\Modules\Commerce\Payments\TransferReferencePolicy;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Tests\TestCase;

class PaymentFoundationTest extends TestCase
{
    public function test_exact_amount_and_currency(): void
    {
        $policy = new PaymentAmountPolicy();

        $this->assertTrue(
            $policy->matches(12500, 'JOD', 12500, 'JOD')
        );

        $this->assertFalse(
            $policy->matches(12500, 'JOD', 12501, 'JOD')
        );

        $this->assertFalse(
            $policy->matches(12500, 'JOD', 12500, 'USD')
        );
    }

    public function test_invalid_amounts_are_rejected(): void
    {
        $policy = new PaymentAmountPolicy();

        $this->assertFalse(
            $policy->matches(0, 'JOD', 0, 'JOD')
        );

        $this->assertFalse(
            $policy->matches(-1, 'JOD', -1, 'JOD')
        );

        $this->assertFalse(
            $policy->matches(100, 'invalid', 100, 'invalid')
        );
    }

    public function test_refund_limits(): void
    {
        $policy = new PaymentAmountPolicy();

        $this->assertTrue(
            $policy->refundable(1000, 300, 700)
        );

        $this->assertFalse(
            $policy->refundable(1000, 300, 701)
        );

        $this->assertFalse(
            $policy->refundable(1000, 1100, 1)
        );

        $this->assertFalse(
            $policy->refundable(1000, 0, -1)
        );
    }

    public function test_disabled_gateway(): void
    {
        config(['khadra-payments.stripe.enabled' => false]);

        $this->assertFalse(
            (new PaymentGatewayRegistry())->enabled('stripe')
        );
    }

    public function test_unknown_gateway(): void
    {
        $this->assertFalse(
            (new PaymentGatewayRegistry())->enabled('unknown')
        );
    }

    public function test_stripe_requires_credentials(): void
    {
        config([
            'khadra-payments.stripe.enabled' => true,
            'khadra-payments.stripe.secret' => null,
            'khadra-payments.stripe.webhook_secret' => null,
        ]);

        $this->assertFalse(
            (new PaymentGatewayRegistry())->enabled('stripe')
        );
    }

    public function test_unimplemented_gateway_stays_disabled(): void
    {
        config(['khadra-payments.cliq.enabled' => true]);

        $this->assertFalse(
            (new PaymentGatewayRegistry())->enabled('cliq')
        );
    }

    private function payload(): string
    {
        return json_encode([
            'id' => 'evt_test123',
            'type' => 'payment_intent.succeeded',
            'livemode' => false,
            'data' => [
                'object' => ['id' => 'pi_test123'],
            ],
        ], JSON_THROW_ON_ERROR);
    }

    public function test_valid_webhook_signature(): void
    {
        $payload = $this->payload();
        $now = 1800000000;
        $secret = 'unit-test-secret';

        $signature = hash_hmac(
            'sha256',
            $now . '.' . $payload,
            $secret
        );

        $event = (new StripeWebhookVerifier())->verify(
            $payload,
            "t={$now},v1={$signature}",
            $secret,
            $now
        );

        $this->assertSame('evt_test123', $event['id']);
    }

    public function test_invalid_webhook_signature(): void
    {
        $this->expectException(
            BadRequestHttpException::class
        );

        (new StripeWebhookVerifier())->verify(
            $this->payload(),
            't=1800000000,v1=' . str_repeat('0', 64),
            'unit-test-secret',
            1800000000
        );
    }

    public function test_expired_webhook(): void
    {
        $this->expectException(
            BadRequestHttpException::class
        );

        $payload = $this->payload();

        $signature = hash_hmac(
            'sha256',
            '1800000000.' . $payload,
            'unit-test-secret'
        );

        (new StripeWebhookVerifier())->verify(
            $payload,
            "t=1800000000,v1={$signature}",
            'unit-test-secret',
            1800000301
        );
    }

    public function test_modified_webhook_payload(): void
    {
        $this->expectException(
            BadRequestHttpException::class
        );

        $payload = $this->payload();

        $signature = hash_hmac(
            'sha256',
            '1800000000.' . $payload,
            'unit-test-secret'
        );

        (new StripeWebhookVerifier())->verify(
            $payload . ' ',
            "t=1800000000,v1={$signature}",
            'unit-test-secret',
            1800000000
        );
    }

    public function test_transfer_reference_normalization(): void
    {
        $policy = new TransferReferencePolicy();

        $this->assertSame(
            'ABC-12345',
            $policy->normalize(' abc-12345 ')
        );

        $this->assertSame(
            $policy->fingerprint('cliq', 'abc-12345', 'account-1'),
            $policy->fingerprint('cliq', 'ABC-12345', 'account-1')
        );
    }

    public function test_invalid_transfer_reference(): void
    {
        $this->expectException(
            \InvalidArgumentException::class
        );

        (new TransferReferencePolicy())->normalize('abc');
    }
}