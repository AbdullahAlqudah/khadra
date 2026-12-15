<?php

namespace Tests\Unit;

use App\Modules\Services\Services\AppointmentEventContext;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class AppointmentEventContextTest extends TestCase
{
    public function test_default_context_is_empty(): void
    {
        $this->assertNull(
            (new AppointmentEventContext())->current()
        );
    }

    public function test_context_is_available_during_operation(): void
    {
        $context = new AppointmentEventContext();

        $result = $context->run(
            'appointment_expired',
            fn () => $context->current()
        );

        $this->assertSame(
            'appointment_expired',
            $result
        );

        $this->assertNull($context->current());
    }

    public function test_context_is_restored_after_exception(): void
    {
        $context = new AppointmentEventContext();

        try {
            $context->run(
                'appointment_expired',
                fn () => throw new RuntimeException('Failure')
            );

            $this->fail('Expected exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Failure',
                $exception->getMessage()
            );
        }

        $this->assertNull($context->current());
    }

    public function test_nested_context_restores_parent(): void
    {
        $context = new AppointmentEventContext();

        $context->run(
            'outer',
            function () use ($context): void {
                $context->run(
                    'inner',
                    function () use ($context): void {
                        $this->assertSame(
                            'inner',
                            $context->current()
                        );
                    }
                );

                $this->assertSame(
                    'outer',
                    $context->current()
                );
            }
        );

        $this->assertNull($context->current());
    }

    public function test_context_returns_operation_result(): void
    {
        $context = new AppointmentEventContext();

        $this->assertSame(
            12,
            $context->run(
                'appointment_expired',
                fn () => 12
            )
        );
    }
}