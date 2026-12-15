<?php

namespace Tests\Unit;

use App\Modules\Quality\Services\WorkflowRules;
use PHPUnit\Framework\TestCase;

class QualityWorkflowTest extends TestCase
{
    public function test_inspection_requires_start_before_result(): void
    {
        $this->assertFalse(
            WorkflowRules::allows('inspections', 'scheduled', 'passed')
        );
    }

    public function test_active_inspection_can_fail(): void
    {
        $this->assertTrue(
            WorkflowRules::allows('inspections', 'in_progress', 'failed')
        );
    }

    public function test_corrective_action_requires_resolution(): void
    {
        $this->assertFalse(
            WorkflowRules::allows('corrective-actions', 'open', 'verified')
        );
    }

    public function test_resolved_action_can_be_verified(): void
    {
        $this->assertTrue(
            WorkflowRules::allows('corrective-actions', 'resolved', 'verified')
        );
    }

    public function test_claim_cannot_skip_review(): void
    {
        $this->assertFalse(
            WorkflowRules::allows('claims', 'submitted', 'approved')
        );
    }

    public function test_approved_claim_can_be_resolved(): void
    {
        $this->assertTrue(
            WorkflowRules::allows('claims', 'approved', 'resolved')
        );
    }

    public function test_closed_ticket_cannot_transition(): void
    {
        $this->assertFalse(
            WorkflowRules::allows('tickets', 'closed', 'in_progress')
        );
    }

    public function test_feedback_can_be_moderated(): void
    {
        $this->assertTrue(
            WorkflowRules::allows('feedback', 'pending', 'approved')
        );
    }

    public function test_unknown_resource_is_rejected(): void
    {
        $this->assertFalse(
            WorkflowRules::allows('unknown', 'open', 'closed')
        );
    }
}