<?php

namespace Tests\Unit;

use App\Modules\Commerce\Payments\OrderPaymentReconciliationPolicy;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class OrderPaymentReconciliationTest extends TestCase
{
    private function order(): object
    {
        return (object) [
            'id' => 10,
            'customer_id' => 20,
            'status' => 'pending_payment',
            'total_minor' => 12500,
            'expires_at' => '2026-12-07 15:00:00',
        ];
    }

    private function transfer(): object
    {
        return (object) [
            'marketplace_order_id' => 10,
            'user_id' => 200,
            'customer_id' => 20,
            'customer_binding_verified_at' => '2026-12-07 11:00:00',
            'status' => 'statement_matched',
            'amount_minor' => 12500,
            'currency' => 'JOD',
            'reviewed_by' => 30,
            'reviewed_at' => '2026-12-07 12:00:00',
            'statement_reference' => 'BANK-123456',
            'statement_fingerprint' => str_repeat('a', 64),
        ];
    }

    private function inspect(
        ?object $order = null,
        ?object $transfer = null,
        bool $captured = false,
        bool $pending = false
    ): array {
        return (new OrderPaymentReconciliationPolicy())->violations(
            $order ?? $this->order(),
            $transfer ?? $this->transfer(),
            'JOD',
            $captured,
            $pending,
            CarbonImmutable::parse(
                '2026-12-07 13:00:00',
                'UTC'
            )
        );
    }

    public function test_valid_transfer_is_eligible(): void
    {
        $this->assertSame([], $this->inspect());
    }

    public function test_paid_order_is_rejected(): void
    {
        $order = $this->order();
        $order->status = 'paid';

        $this->assertContains(
            'order_not_payable',
            $this->inspect(order: $order)
        );
    }

    public function test_expired_order_is_rejected(): void
    {
        $order = $this->order();
        $order->expires_at = '2026-12-07 12:00:00';

        $this->assertContains(
            'order_expired',
            $this->inspect(order: $order)
        );
    }

    public function test_wrong_customer_is_rejected(): void
    {
        $transfer = $this->transfer();
        $transfer->customer_id = 99;

        $this->assertContains(
            'ownership_mismatch',
            $this->inspect(transfer: $transfer)
        );
    }

    public function test_unmatched_transfer_is_rejected(): void
    {
        $transfer = $this->transfer();
        $transfer->status = 'submitted';

        $this->assertContains(
            'transfer_not_matched',
            $this->inspect(transfer: $transfer)
        );
    }

    public function test_missing_review_is_rejected(): void
    {
        $transfer = $this->transfer();
        $transfer->reviewed_by = null;

        $this->assertContains(
            'invalid_review',
            $this->inspect(transfer: $transfer)
        );
    }

    public function test_self_review_is_rejected(): void
    {
        $transfer = $this->transfer();
        $transfer->reviewed_by = 200;

        $this->assertContains(
            'invalid_review',
            $this->inspect(transfer: $transfer)
        );
    }

    public function test_wrong_amount_is_rejected(): void
    {
        $transfer = $this->transfer();
        $transfer->amount_minor = 12000;

        $this->assertContains(
            'amount_or_currency_mismatch',
            $this->inspect(transfer: $transfer)
        );
    }

    public function test_wrong_currency_is_rejected(): void
    {
        $transfer = $this->transfer();
        $transfer->currency = 'USD';

        $this->assertContains(
            'amount_or_currency_mismatch',
            $this->inspect(transfer: $transfer)
        );
    }

    public function test_duplicate_capture_is_rejected(): void
    {
        $this->assertContains(
            'payment_already_captured',
            $this->inspect(captured: true)
        );
    }

    public function test_pending_payment_is_rejected(): void
    {
        $this->assertContains(
            'another_payment_pending',
            $this->inspect(pending: true)
        );
    }
}