<?php

namespace Tests\Feature;

use App\Modules\Services\Models\AgriculturalServiceRequest;
use App\Modules\Services\Services\AppointmentConflictService;
use App\Modules\Services\Services\AppointmentRequestSynchronization;
use App\Modules\Services\Services\AppointmentWindow;
use DateTimeImmutable;
use LogicException;
use Tests\TestCase;

class AppointmentTransactionGuardTest extends TestCase
{
    public function test_conflict_check_requires_transaction(): void
    {
        $window = new AppointmentWindow(
            new DateTimeImmutable('2027-01-01T12:00:00Z'),
            new DateTimeImmutable('2027-01-01T13:00:00Z')
        );

        $this->expectException(LogicException::class);

        app(AppointmentConflictService::class)
            ->ensureParticipantAvailable(1, $window);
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