<?php

namespace Tests\Unit;

use App\Modules\Finance\Services\OperationsPaymentPolicy;
use PHPUnit\Framework\TestCase;

final class OperationsPaymentPolicyTest extends TestCase
{
    private function state(
        string $resource,
        string $status,
        string $amount
    ): array {
        return (new OperationsPaymentPolicy())
            ->evaluate($resource, $status, $amount);
    }

    public function test_free_pending_subscription(): void
    {
        $result = $this->state('subscription', 'pending', '0');

        $this->assertSame('free_workflow', $result['state']);
        $this->assertFalse($result['requires_payment']);
    }

    public function test_paid_pending_subscription(): void
    {
        $result = $this->state('subscription', 'pending', '5000');

        $this->assertTrue($result['requires_payment']);
        $this->assertFalse($result['payment_available']);
        $this->assertSame(
            'verified_payment_unavailable',
            $result['state']
        );
    }

    public function test_active_paid_subscription_requires_verification(): void
    {
        $this->assertSame(
            'verification_required',
            $this->state('subscription', 'active', '5000')['state']
        );
    }

    public function test_free_active_subscription(): void
    {
        $this->assertSame(
            'free_active',
            $this->state('subscription', 'active', '0')['state']
        );
    }

    public function test_paid_rental_is_not_verified(): void
    {
        $result = $this->state('rental', 'confirmed', '10000');

        $this->assertFalse($result['verified_payment']);
        $this->assertFalse($result['wallet_payment_available']);
    }

    public function test_active_paid_rental_requires_review(): void
    {
        $this->assertSame(
            'verification_required',
            $this->state('rental', 'active', '10000')['state']
        );
    }

    public function test_closed_rental(): void
    {
        $this->assertSame(
            'closed',
            $this->state('rental', 'returned', '10000')['state']
        );
    }

    public function test_negative_amount_is_invalid(): void
    {
        $this->assertSame(
            'invalid_record',
            $this->state('subscription', 'pending', '-100')['state']
        );
    }

    public function test_fractional_minor_amount_is_invalid(): void
    {
        $this->assertSame(
            'invalid_record',
            $this->state('subscription', 'pending', '10.5')['state']
        );
    }

    public function test_unknown_resource_is_invalid(): void
    {
        $this->assertSame(
            'invalid_record',
            $this->state('unknown', 'pending', '0')['state']
        );
    }

    public function test_unknown_status_requires_review(): void
    {
        $this->assertSame(
            'verification_required',
            $this->state('rental', 'unknown', '0')['state']
        );
    }

    public function test_large_amount_is_not_converted_to_float(): void
    {
        $result = $this->state(
            'subscription',
            'pending',
            '18446744073709551615'
        );

        $this->assertTrue($result['requires_payment']);
        $this->assertFalse($result['payment_available']);
    }

    public function test_no_unverified_payment_methods(): void
    {
        $result = $this->state('rental', 'requested', '1000');

        $this->assertSame([], $result['available_methods']);
        $this->assertFalse($result['verified_payment']);
    }
}