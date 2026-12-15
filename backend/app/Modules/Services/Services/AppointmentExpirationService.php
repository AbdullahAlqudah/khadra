<?php

namespace App\Modules\Services\Services;

use App\Modules\Services\Models\AgriculturalServiceAppointment;
use App\Modules\Services\Models\AgriculturalServiceRequest;
use Illuminate\Support\Facades\DB;

final class AppointmentExpirationService
{
    public function __construct(
        private readonly AppointmentRequestSynchronization $synchronization
    ) {}

    public function expire(): int
    {
        $count = 0;

        $cutoff = now('UTC')->format('Y-m-d H:i:s');

        AgriculturalServiceRequest::query()
            ->whereIn(
                'id',
                AgriculturalServiceAppointment::query()
                    ->select('agricultural_service_request_id')
                    ->where('status', 'proposed')
                    ->where('starts_at', '<=', $cutoff)
            )
            ->select('id')
            ->chunkById(100, function ($requests) use (&$count) {
                foreach ($requests as $candidate) {
                    $count += DB::transaction(
                        function () use ($candidate): int {
                            $request = AgriculturalServiceRequest::query()
                                ->whereKey($candidate->id)
                                ->lockForUpdate()
                                ->first();

                            if (!$request) {
                                return 0;
                            }

                            return $this->synchronization
                                ->expireForRequest($request);
                        },
                        3
                    );
                }
            });

        return $count;
    }
}