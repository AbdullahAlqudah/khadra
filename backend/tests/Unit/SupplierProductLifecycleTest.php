<?php

namespace Tests\Unit;

use App\Modules\Partners\Services\SupplierProductLifecycle;
use PHPUnit\Framework\TestCase;

class SupplierProductLifecycleTest extends TestCase
{
    public function test_draft_can_be_activated(): void
    {
        $this->assertTrue(
            SupplierProductLifecycle::canTransition(
                'draft',
                'active'
            )
        );
    }

    public function test_active_can_be_archived(): void
    {
        $this->assertTrue(
            SupplierProductLifecycle::canTransition(
                'active',
                'archived'
            )
        );
    }

    public function test_archived_cannot_be_reactivated(): void
    {
        $this->assertFalse(
            SupplierProductLifecycle::canTransition(
                'archived',
                'active'
            )
        );
    }

    public function test_archived_cannot_be_edited(): void
    {
        $this->assertFalse(
            SupplierProductLifecycle::canEdit('archived')
        );
    }

    public function test_archive_is_idempotent(): void
    {
        $this->assertTrue(
            SupplierProductLifecycle::canTransition(
                'archived',
                'archived'
            )
        );
    }

    public function test_unknown_status_is_rejected(): void
    {
        $this->assertFalse(
            SupplierProductLifecycle::canTransition(
                'unknown',
                'active'
            )
        );

        $this->assertFalse(
            SupplierProductLifecycle::canEdit('unknown')
        );
    }

    public function test_unknown_target_is_rejected(): void
    {
        $this->assertFalse(
            SupplierProductLifecycle::canTransition(
                'draft',
                'approved'
            )
        );
    }
}