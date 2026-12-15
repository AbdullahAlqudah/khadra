<?php

namespace Tests\Unit;

use App\Modules\Procurement\Services\SupplierOrderResponsePolicy;
use PHPUnit\Framework\TestCase;

class SupplierOrderResponsePolicyTest extends TestCase
{
    public function test_issued_order_can_be_accepted(): void
    {
        $this->assertTrue(
            SupplierOrderResponsePolicy::allows(
                'ordered', null, 'accepted'
            )
        );
    }

    public function test_issued_order_can_be_declined(): void
    {
        $this->assertTrue(
            SupplierOrderResponsePolicy::allows(
                'ordered', null, 'declined'
            )
        );
    }

    public function test_accepted_order_can_be_prepared(): void
    {
        $this->assertTrue(
            SupplierOrderResponsePolicy::allows(
                'ordered', 'accepted', 'preparing'
            )
        );
    }

    public function test_prepared_order_can_be_dispatched(): void
    {
        $this->assertTrue(
            SupplierOrderResponsePolicy::allows(
                'ordered', 'preparing', 'dispatched'
            )
        );
    }

    public function test_supplier_cannot_skip_preparation(): void
    {
        $this->assertFalse(
            SupplierOrderResponsePolicy::allows(
                'ordered', 'accepted', 'dispatched'
            )
        );
    }

    public function test_draft_order_has_no_actions(): void
    {
        $this->assertSame(
            [],
            SupplierOrderResponsePolicy::actions(
                'draft', null
            )
        );
    }

    public function test_cancelled_order_has_no_actions(): void
    {
        $this->assertSame(
            [],
            SupplierOrderResponsePolicy::actions(
                'cancelled', 'accepted'
            )
        );
    }

    public function test_received_order_has_no_actions(): void
    {
        $this->assertSame(
            [],
            SupplierOrderResponsePolicy::actions(
                'received', 'preparing'
            )
        );
    }

    public function test_declined_response_is_terminal(): void
    {
        $this->assertSame(
            [],
            SupplierOrderResponsePolicy::actions(
                'ordered', 'declined'
            )
        );
    }

    public function test_dispatched_response_is_terminal(): void
    {
        $this->assertSame(
            [],
            SupplierOrderResponsePolicy::actions(
                'ordered', 'dispatched'
            )
        );
    }

    public function test_unknown_response_is_denied(): void
    {
        $this->assertSame(
            [],
            SupplierOrderResponsePolicy::actions(
                'ordered', 'unknown'
            )
        );
    }

    public function test_supplier_cannot_confirm_receipt(): void
    {
        $this->assertFalse(
            SupplierOrderResponsePolicy::allows(
                'ordered', 'dispatched', 'received'
            )
        );
    }

    public function test_supplier_cannot_confirm_payment(): void
    {
        $this->assertFalse(
            SupplierOrderResponsePolicy::allows(
                'ordered', 'accepted', 'paid'
            )
        );
    }
}