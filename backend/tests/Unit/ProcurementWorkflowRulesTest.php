<?php

namespace Tests\Unit;

use App\Modules\Procurement\Services\ProcurementWorkflowRules as Rules;
use PHPUnit\Framework\TestCase;

final class ProcurementWorkflowRulesTest extends TestCase
{
    public function test_draft_can_be_cancelled(): void
    {
        $this->assertTrue(
            Rules::canCancel('draft', null, false)
        );
    }

    public function test_accepted_order_can_be_cancelled(): void
    {
        $this->assertTrue(
            Rules::canCancel('ordered', 'accepted', false)
        );
    }

    public function test_preparing_order_can_be_cancelled(): void
    {
        $this->assertTrue(
            Rules::canCancel('ordered', 'preparing', false)
        );
    }

    public function test_declined_order_can_be_cancelled(): void
    {
        $this->assertTrue(
            Rules::canCancel('ordered', 'declined', false)
        );
    }

    public function test_dispatched_order_cannot_be_cancelled(): void
    {
        $this->assertFalse(
            Rules::canCancel('ordered', 'dispatched', false)
        );
    }

    public function test_order_with_receipts_cannot_be_cancelled(): void
    {
        $this->assertFalse(
            Rules::canCancel('ordered', 'accepted', true)
        );
    }

    public function test_completed_order_cannot_be_cancelled(): void
    {
        $this->assertFalse(
            Rules::canCancel('received', 'dispatched', true)
        );
    }

    public function test_supplier_cannot_respond_after_receipt(): void
    {
        $this->assertFalse(
            Rules::canRespond('ordered', null, 'declined', true)
        );
    }

    public function test_supplier_can_accept_unreceived_order(): void
    {
        $this->assertTrue(
            Rules::canRespond('ordered', null, 'accepted', false)
        );
    }

    public function test_managed_stock_requires_dispatch(): void
    {
        $this->assertFalse(
            Rules::canReceiveManagedStock('ordered', 'accepted')
        );
    }

    public function test_dispatched_managed_stock_can_be_received(): void
    {
        $this->assertTrue(
            Rules::canReceiveManagedStock('ordered', 'dispatched')
        );
    }

    public function test_partial_managed_receipt_is_allowed(): void
    {
        $this->assertTrue(
            Rules::canReceiveManagedStock(
                'partially_received', 'dispatched'
            )
        );
    }

    public function test_matching_product_is_valid(): void
    {
        $this->assertTrue(
            Rules::validMapping(1, 1, 2, 2, 3, 3, 'kg', 'kg')
        );
    }

    public function test_different_supplier_is_invalid(): void
    {
        $this->assertFalse(
            Rules::validMapping(1, 9, 2, 2, 3, 3, 'kg', 'kg')
        );
    }

    public function test_different_variant_is_invalid(): void
    {
        $this->assertFalse(
            Rules::validMapping(1, 1, 2, 9, 3, 3, 'kg', 'kg')
        );
    }

    public function test_different_currency_is_invalid(): void
    {
        $this->assertFalse(
            Rules::validMapping(1, 1, 2, 2, 3, 9, 'kg', 'kg')
        );
    }

    public function test_different_units_are_invalid(): void
    {
        $this->assertFalse(
            Rules::validMapping(1, 1, 2, 2, 3, 3, 'kg', 'box')
        );
    }

    public function test_missing_units_are_invalid(): void
    {
        $this->assertFalse(
            Rules::validMapping(1, 1, 2, 2, 3, 3, '', '')
        );
    }
}