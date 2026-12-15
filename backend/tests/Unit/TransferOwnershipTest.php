<?php

namespace Tests\Unit;

use App\Modules\Commerce\Payments\TransferOwnershipPolicy;
use App\Modules\Commerce\Payments\TransferReferencePolicy;
use PHPUnit\Framework\TestCase;

class TransferOwnershipTest extends TestCase
{
    private function order(): object
    {
        return (object) [
            'id' => 10,
            'customer_id' => 20,
        ];
    }

    private function transfer(): object
    {
        return (object) [
            'marketplace_order_id' => 10,
            'customer_id' => 20,
            'user_id' => 200,
            'customer_binding_verified_at' =>
                '2026-12-07 12:00:00',
        ];
    }

    public function test_actor_and_customer_are_distinct(): void
    {
        $this->assertTrue(
            (new TransferOwnershipPolicy())->matches(
                $this->order(),
                $this->transfer()
            )
        );
    }

    public function test_wrong_customer_is_denied(): void
    {
        $transfer = $this->transfer();
        $transfer->customer_id = 99;

        $this->assertFalse(
            (new TransferOwnershipPolicy())->matches(
                $this->order(),
                $transfer
            )
        );
    }

    public function test_wrong_order_is_denied(): void
    {
        $transfer = $this->transfer();
        $transfer->marketplace_order_id = 99;

        $this->assertFalse(
            (new TransferOwnershipPolicy())->matches(
                $this->order(),
                $transfer
            )
        );
    }

    public function test_legacy_unverified_binding_is_denied(): void
    {
        $transfer = $this->transfer();
        $transfer->customer_binding_verified_at = null;

        $this->assertFalse(
            (new TransferOwnershipPolicy())->matches(
                $this->order(),
                $transfer
            )
        );
    }

    public function test_independent_reviewer_is_allowed(): void
    {
        $this->assertTrue(
            (new TransferOwnershipPolicy())
                ->independentReviewer(30, 10, 20)
        );
    }

    public function test_submitter_cannot_approve(): void
    {
        $this->assertFalse(
            (new TransferOwnershipPolicy())
                ->independentReviewer(10, 10, 20)
        );
    }

    public function test_previous_reviewer_cannot_approve(): void
    {
        $this->assertFalse(
            (new TransferOwnershipPolicy())
                ->independentReviewer(20, 10, 20)
        );
    }

    public function test_missing_previous_reviewer_is_denied(): void
    {
        $this->assertFalse(
            (new TransferOwnershipPolicy())
                ->independentReviewer(30, 10, 0)
        );
    }

    public function test_reference_fingerprint_named_arguments(): void
    {
        $policy = new TransferReferencePolicy();

        $actual = $policy->fingerprint(
            provider: 'cliq',
            reference: 'ref-123456',
            receivingAccountId: 'account-1'
        );

        $expected = hash('sha256', json_encode([
            'cliq',
            'account-1',
            'REF-123456',
        ], JSON_THROW_ON_ERROR));

        $this->assertSame($expected, $actual);
    }
}