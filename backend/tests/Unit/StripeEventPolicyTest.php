<?php

namespace Tests\Unit;

use App\Modules\Commerce\Payments\StripeEventPolicy;
use PHPUnit\Framework\TestCase;

class StripeEventPolicyTest extends TestCase
{
    private function event(): array
    {
        return [
            'id' => 'evt_example123',
            'type' => 'payment_intent.succeeded',
            'livemode' => false,
            'data' => [
                'object' => [
                    'id' => 'pi_example123',
                    'object' => 'payment_intent',
                ],
            ],
        ];
    }

    public function test_supported_event_is_received(): void
    {
        $result = (new StripeEventPolicy())->normalize(
            $this->event()
        );

        $this->assertSame('received', $result['status']);
        $this->assertSame('stripe', $result['provider']);
        $this->assertFalse($result['live_mode']);
        $this->assertSame(
            'pi_example123',
            $result['provider_object_id']
        );
    }

    public function test_unsupported_event_is_ignored(): void
    {
        $event = $this->event();
        $event['type'] = 'customer.created';

        $result = (new StripeEventPolicy())->normalize($event);

        $this->assertSame('ignored', $result['status']);
    }

    public function test_invalid_event_id_is_rejected(): void
    {
        $event = $this->event();
        $event['id'] = '../invalid';

        $this->expectException(\InvalidArgumentException::class);

        (new StripeEventPolicy())->normalize($event);
    }

    public function test_invalid_live_mode_is_rejected(): void
    {
        $event = $this->event();
        $event['livemode'] = 'false';

        $this->expectException(\InvalidArgumentException::class);

        (new StripeEventPolicy())->normalize($event);
    }

    public function test_invalid_payment_object_is_rejected(): void
    {
        $event = $this->event();
        $event['data']['object']['object'] = 'customer';

        $this->expectException(\InvalidArgumentException::class);

        (new StripeEventPolicy())->normalize($event);
    }

    public function test_invalid_payment_id_is_rejected(): void
    {
        $event = $this->event();
        $event['data']['object']['id'] = 'cus_example';

        $this->expectException(\InvalidArgumentException::class);

        (new StripeEventPolicy())->normalize($event);
    }

    public function test_missing_object_is_rejected(): void
    {
        $event = $this->event();
        unset($event['data']);

        $this->expectException(\InvalidArgumentException::class);

        (new StripeEventPolicy())->normalize($event);
    }
}