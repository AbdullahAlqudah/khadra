<?php

namespace Tests\Unit;

use App\Modules\Procurement\Services\SupplierReceiptPolicy;
use PHPUnit\Framework\TestCase;

final class SupplierReceiptPolicyTest extends TestCase
{
    public function test_declined_order_cannot_receive_goods(): void
    {
        $this->assertFalse(
            SupplierReceiptPolicy::allows('ordered', 'declined')
        );
    }

    public function test_manual_procurement_remains_supported(): void
    {
        $this->assertTrue(
            SupplierReceiptPolicy::allows('ordered', null)
        );
    }

    public function test_accepted_order_can_receive_goods(): void
    {
        $this->assertTrue(
            SupplierReceiptPolicy::allows('ordered', 'accepted')
        );
    }

    public function test_preparing_order_can_receive_goods(): void
    {
        $this->assertTrue(
            SupplierReceiptPolicy::allows('ordered', 'preparing')
        );
    }

    public function test_dispatched_order_can_receive_goods(): void
    {
        $this->assertTrue(
            SupplierReceiptPolicy::allows('ordered', 'dispatched')
        );
    }

    public function test_partial_receipt_can_continue(): void
    {
        $this->assertTrue(
            SupplierReceiptPolicy::allows(
                'partially_received',
                'dispatched'
            )
        );
    }

    public function test_draft_order_cannot_receive_goods(): void
    {
        $this->assertFalse(
            SupplierReceiptPolicy::allows('draft', null)
        );
    }

    public function test_cancelled_order_cannot_receive_goods(): void
    {
        $this->assertFalse(
            SupplierReceiptPolicy::allows('cancelled', 'accepted')
        );
    }

    public function test_completed_order_cannot_receive_goods(): void
    {
        $this->assertFalse(
            SupplierReceiptPolicy::allows('received', 'dispatched')
        );
    }

    public function test_unknown_response_is_denied(): void
    {
        $this->assertFalse(
            SupplierReceiptPolicy::allows('ordered', 'unknown')
        );
    }

    public function test_unknown_order_status_is_denied(): void
    {
        $this->assertFalse(
            SupplierReceiptPolicy::allows('unknown', null)
        );
    }
}