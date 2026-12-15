<?php

namespace Tests\Unit;

use App\Modules\Finance\Payments\Data\PaymentMoney;
use App\Modules\Finance\Payments\Data\PaymentRequest;
use App\Modules\Finance\Payments\PaymentVerificationPolicy;
use App\Modules\Finance\Payments\PaymentLifecyclePolicy;
use App\Modules\Finance\Payments\RefundAmountPolicy;
use PHPUnit\Framework\TestCase;

class PaymentGatewaySecurityTest extends TestCase
{
    public function test_verified_capture_matches(): void
    {
        $money = new PaymentMoney('20000', 'JOD', 3);

        $this->assertTrue(
            PaymentVerificationPolicy::matches(
                $money,
                $money,
                'PAY-1',
                'PAY-1',
                'captured',
                true
            )
        );
    }

    public function test_unverified_capture_is_rejected(): void
    {
        $money = new PaymentMoney('20000', 'JOD', 3);

        $this->assertFalse(
            PaymentVerificationPolicy::matches(
                $money,
                $money,
                'PAY-1',
                'PAY-1',
                'captured',
                false
            )
        );
    }

    public function test_wrong_amount_is_rejected(): void
    {
        $this->assertFalse(
            PaymentVerificationPolicy::matches(
                new PaymentMoney('20000', 'JOD', 3),
                new PaymentMoney('10000', 'JOD', 3),
                'PAY-1',
                'PAY-1',
                'captured',
                true
            )
        );
    }

    public function test_wrong_reference_is_rejected(): void
    {
        $money = new PaymentMoney('20000', 'JOD', 3);

        $this->assertFalse(
            PaymentVerificationPolicy::matches(
                $money,
                $money,
                'PAY-1',
                'PAY-2',
                'captured',
                true
            )
        );
    }

    public function test_pending_payment_is_not_capture(): void
    {
        $money = new PaymentMoney('20000', 'JOD', 3);

        $this->assertFalse(
            PaymentVerificationPolicy::matches(
                $money,
                $money,
                'PAY-1',
                'PAY-1',
                'pending',
                true
            )
        );
    }

    public function test_pending_can_be_captured(): void
    {
        $this->assertTrue(
            PaymentLifecyclePolicy::allows(
                'pending', 'captured'
            )
        );
    }

    public function test_cancelled_cannot_be_captured(): void
    {
        $this->assertFalse(
            PaymentLifecyclePolicy::allows(
                'cancelled', 'captured'
            )
        );
    }

    public function test_refunded_cannot_be_captured(): void
    {
        $this->assertFalse(
            PaymentLifecyclePolicy::allows(
                'refunded', 'captured'
            )
        );
    }

    public function test_partial_refund(): void
    {
        $this->assertTrue(
            RefundAmountPolicy::allows(
                '20000', '5000', '10000'
            )
        );
    }

    public function test_excess_refund_is_rejected(): void
    {
        $this->assertFalse(
            RefundAmountPolicy::allows(
                '20000', '5000', '16000'
            )
        );
    }

    public function test_zero_refund_is_rejected(): void
    {
        $this->assertFalse(
            RefundAmountPolicy::allows(
                '20000', '0', '0'
            )
        );
    }

    public function test_fingerprint_changes_with_amount(): void
    {
        $first = new PaymentRequest(
            'ORDER-1',
            'marketplace_order',
            new PaymentMoney('1000', 'JOD', 3),
            'request-key-00001'
        );

        $second = new PaymentRequest(
            'ORDER-1',
            'marketplace_order',
            new PaymentMoney('2000', 'JOD', 3),
            'request-key-00001'
        );

        $this->assertNotSame(
            $first->fingerprint(),
            $second->fingerprint()
        );
    }

    public function test_fingerprint_is_deterministic(): void
    {
        $request = new PaymentRequest(
            'ORDER-1',
            'marketplace_order',
            new PaymentMoney('1000', 'JOD', 3),
            'request-key-00001'
        );

        $this->assertSame(
            $request->fingerprint(),
            $request->fingerprint()
        );
    }
}