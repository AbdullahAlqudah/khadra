<?php

namespace Tests\Feature;

use App\Modules\Services\Models\AgriculturalServiceRequest;
use App\Modules\Services\Services\AppointmentEventContext;
use App\Modules\Services\Services\AppointmentRequestSynchronization;
use LogicException;
use Tests\TestCase;

class AppointmentSynchronizationSafetyTest extends TestCase
{
    public function test_context_is_shared_in_current_scope(): void
    {
        $this->assertSame(
            app(AppointmentEventContext::class),
            app(AppointmentEventContext::class)
        );
    }

    public function test_cancellation_requires_transaction(): void
    {
        $this->expectException(LogicException::class);

        app(AppointmentRequestSynchronization::class)
            ->cancelForRequest(
                new AgriculturalServiceRequest()
            );
    }

    public function test_expiration_requires_transaction(): void
    {
        $this->expectException(LogicException::class);

        app(AppointmentRequestSynchronization::class)
            ->expireForRequest(
                new AgriculturalServiceRequest()
            );
    }
}