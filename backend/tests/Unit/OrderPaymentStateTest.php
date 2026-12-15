<?php

namespace Tests\Unit;

use App\Modules\Commerce\Payments\OrderPaymentStatePolicy;
use PHPUnit\Framework\TestCase;

final class OrderPaymentStateTest extends TestCase
{
    private function state(
        string $status = 'pending_payment',
        bool $expired = false,
        bool $enabled = true,
        array $attempts = [],
        array $transfers = []
    ): array {
        return (new OrderPaymentStatePolicy())->resolve(
            $status,
            $expired,
            $enabled,
            $attempts,
            $transfers
        );
    }

    public function test_available_sandbox(): void
    {
        $this->assertTrue(
            $this->state()['sandbox_available']
        );
    }

    public function test_disabled_sandbox(): void
    {
        $this->assertFalse(
            $this->state(enabled: false)['sandbox_available']
        );
    }

    public function test_expired_order(): void
    {
        $this->assertSame(
            'reservation_expired',
            $this->state(expired: true)['state']
        );
    }

    public function test_closed_order(): void
    {
        $this->assertFalse(
            $this->state(status: 'cancelled')['sandbox_available']
        );
    }

    public function test_transfer_blocks_sandbox(): void
    {
        $state = $this->state(transfers: [
            ['status' => 'under_review'],
        ]);

        $this->assertTrue($state['requires_review']);
        $this->assertFalse($state['sandbox_available']);
    }

    public function test_pending_sandbox_can_resume(): void
    {
        $this->assertSame(
            'sandbox_pending',
            $this->state(attempts: [
                ['provider' => 'sandbox', 'status' => 'pending'],
            ])['state']
        );
    }

    public function test_duplicate_attempts_block_payment(): void
    {
        $attempt = [
            'provider' => 'sandbox',
            'status' => 'pending',
        ];

        $this->assertSame(
            'payment_conflict',
            $this->state(attempts: [
                $attempt,
                $attempt,
            ])['state']
        );
    }

    public function test_sandbox_capture_is_not_real_revenue(): void
    {
        $state = $this->state(
            status: 'paid',
            attempts: [
                ['provider' => 'sandbox', 'status' => 'captured'],
            ]
        );

        $this->assertSame('sandbox_paid', $state['state']);
        $this->assertFalse($state['verified_real_payment']);
        $this->assertFalse($state['live_payment_available']);
    }

    public function test_paid_without_capture_requires_review(): void
    {
        $this->assertTrue(
            $this->state(status: 'paid')['requires_review']
        );
    }

    public function test_external_capture_requires_verification(): void
    {
        $state = $this->state(
            status: 'paid',
            attempts: [
                ['provider' => 'stripe', 'status' => 'captured'],
            ]
        );

        $this->assertTrue($state['requires_review']);
        $this->assertFalse($state['verified_real_payment']);
    }

    public function test_captured_pending_order_is_blocked(): void
    {
        $state = $this->state(attempts: [
            ['provider' => 'sandbox', 'status' => 'captured'],
        ]);

        $this->assertFalse($state['sandbox_available']);
        $this->assertTrue($state['requires_review']);
    }

    public function test_transfer_and_attempt_conflict(): void
    {
        $state = $this->state(
            attempts: [
                ['provider' => 'sandbox', 'status' => 'pending'],
            ],
            transfers: [
                ['status' => 'submitted'],
            ]
        );

        $this->assertSame('payment_conflict', $state['state']);
    }
}