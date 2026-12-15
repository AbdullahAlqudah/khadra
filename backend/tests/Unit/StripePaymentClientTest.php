<?php

namespace Tests\Unit;

use App\Modules\Commerce\Payments\PaymentGatewayRegistry;
use App\Modules\Commerce\Payments\StripeCapturePolicy;
use App\Modules\Commerce\Payments\StripePaymentClient;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StripePaymentClientTest extends TestCase
{
    private const ATTEMPT = '01ARZ3NDEKTSV4RRFFQ69G5FAV';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        config([
            'khadra-payments.stripe.enabled' => true,
            'khadra-payments.stripe.secret' => 'sk_test_example',
            'khadra-payments.stripe.webhook_secret' => 'whsec_example',
        ]);
    }

    private function intent(): array
    {
        return [
            'id' => 'pi_example123',
            'object' => 'payment_intent',
            'amount' => 12500,
            'amount_received' => 12500,
            'currency' => 'jod',
            'status' => 'succeeded',
            'livemode' => false,
            'client_secret' => 'pi_example123_secret_test',
            'metadata' => [
                'khadra_attempt' => self::ATTEMPT,
            ],
        ];
    }

    public function test_create_intent_uses_idempotency_key(): void
    {
        Http::fake([
            'https://api.stripe.com/v1/payment_intents' =>
                Http::response($this->intent(), 200),
        ]);

        $result = (new StripePaymentClient())->createIntent(
            12500,
            'JOD',
            self::ATTEMPT
        );

        $this->assertSame(
            'pi_example123',
            $result['provider_id']
        );

        Http::assertSent(fn ($request) =>
            $request->hasHeader(
                'Idempotency-Key',
                'khadra-payment-' . self::ATTEMPT
            )
        );
    }

    public function test_retrieve_intent(): void
    {
        Http::fake([
            'https://api.stripe.com/v1/payment_intents/pi_example123'
                => Http::response($this->intent(), 200),
        ]);

        $result = (new StripePaymentClient())->retrieve(
            'pi_example123'
        );

        $this->assertSame('succeeded', $result['status']);
    }

    public function test_valid_capture(): void
    {
        $this->assertTrue(
            (new StripeCapturePolicy())->matches(
                $this->intent(),
                'pi_example123',
                self::ATTEMPT,
                12500,
                'JOD',
                false
            )
        );
    }

    public function test_wrong_amount_is_rejected(): void
    {
        $intent = $this->intent();
        $intent['amount_received'] = 12000;

        $this->assertFalse(
            (new StripeCapturePolicy())->matches(
                $intent,
                'pi_example123',
                self::ATTEMPT,
                12500,
                'JOD',
                false
            )
        );
    }

    public function test_test_mode_cannot_confirm_live_payment(): void
    {
        $this->assertFalse(
            (new StripeCapturePolicy())->matches(
                $this->intent(),
                'pi_example123',
                self::ATTEMPT,
                12500,
                'JOD',
                true
            )
        );
    }

    public function test_pending_payment_is_not_capture(): void
    {
        $intent = $this->intent();
        $intent['status'] = 'processing';

        $this->assertFalse(
            (new StripeCapturePolicy())->matches(
                $intent,
                'pi_example123',
                self::ATTEMPT,
                12500,
                'JOD',
                false
            )
        );
    }

    public function test_stripe_not_exposed_to_checkout_yet(): void
    {
        $registry = new PaymentGatewayRegistry();

        $this->assertTrue($registry->configured('stripe'));
        $this->assertFalse($registry->enabled('stripe'));
    }

    public function test_provider_failure(): void
    {
        Http::fake([
            'https://api.stripe.com/v1/payment_intents'
                => Http::response([], 500),
        ]);

        $this->expectException(\RuntimeException::class);

        (new StripePaymentClient())->createIntent(
            12500,
            'JOD',
            self::ATTEMPT
        );
    }
}