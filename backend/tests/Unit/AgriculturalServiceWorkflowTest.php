<?php

namespace Tests\Unit;

use App\Modules\Services\Services\AgriculturalServiceWorkflow;
use PHPUnit\Framework\TestCase;

class AgriculturalServiceWorkflowTest extends TestCase
{
    private AgriculturalServiceWorkflow $workflow;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workflow = new AgriculturalServiceWorkflow();
    }

    public function test_requested_service_can_receive_quote(): void
    {
        $this->assertTrue($this->workflow->canQuote('requested'));
    }

    public function test_quoted_service_can_receive_revised_quote(): void
    {
        $this->assertTrue($this->workflow->canQuote('quoted'));
    }

    public function test_accepted_service_cannot_receive_new_quote(): void
    {
        $this->assertFalse($this->workflow->canQuote('accepted'));
    }

    public function test_customer_can_cancel_requested_service(): void
    {
        $this->assertTrue($this->workflow->canCancel('requested'));
    }

    public function test_customer_can_cancel_quoted_service(): void
    {
        $this->assertTrue($this->workflow->canCancel('quoted'));
    }

    public function test_completed_service_cannot_be_cancelled(): void
    {
        $this->assertFalse($this->workflow->canCancel('completed'));
    }

    public function test_only_offered_quote_can_be_accepted(): void
    {
        $this->assertTrue(
            $this->workflow->canAccept('quoted', 'offered')
        );

        $this->assertFalse(
            $this->workflow->canAccept('quoted', 'superseded')
        );
    }

    public function test_cancelled_request_cannot_accept_quote(): void
    {
        $this->assertFalse(
            $this->workflow->canAccept('cancelled', 'offered')
        );
    }

    public function test_accepted_request_can_be_scheduled(): void
    {
        $this->assertSame(
            'scheduled',
            $this->workflow->nextStatus('accepted', 'schedule')
        );
    }

    public function test_scheduled_request_can_start(): void
    {
        $this->assertSame(
            'in_progress',
            $this->workflow->nextStatus('scheduled', 'start')
        );
    }

    public function test_in_progress_request_can_complete(): void
    {
        $this->assertSame(
            'completed',
            $this->workflow->nextStatus('in_progress', 'complete')
        );
    }

    public function test_workflow_cannot_skip_states(): void
    {
        $this->assertNull(
            $this->workflow->nextStatus('requested', 'complete')
        );

        $this->assertNull(
            $this->workflow->nextStatus('accepted', 'start')
        );
    }

    public function test_unknown_action_is_rejected(): void
    {
        $this->assertFalse(
            $this->workflow->canTransition('accepted', 'approve')
        );
    }

    public function test_terminal_states_are_recognized(): void
    {
        $this->assertTrue($this->workflow->isTerminal('completed'));
        $this->assertTrue($this->workflow->isTerminal('cancelled'));
        $this->assertFalse($this->workflow->isTerminal('scheduled'));
    }

    public function test_service_cannot_start_early(): void
    {
        $this->assertFalse(
            $this->workflow->canStartOn('2027-01-02', '2027-01-01')
        );
    }

    public function test_service_can_start_on_scheduled_date(): void
    {
        $this->assertTrue(
            $this->workflow->canStartOn('2027-01-01', '2027-01-01')
        );
    }

    public function test_missing_schedule_is_rejected(): void
    {
        $this->assertFalse(
            $this->workflow->canStartOn(null, '2027-01-01')
        );
    }
}