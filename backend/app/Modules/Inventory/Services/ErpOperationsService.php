<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Procurement\Services\ProcurementQualityService;
use App\Modules\Workforce\Services\WorkforceOperationalMonitor;
use Illuminate\Support\Facades\DB;

final class ErpOperationsService
{
    public function inspect(): array
    {
        return DB::transaction(function (): array {
            $tracking = app(
                StockTrackingAudit::class
            )->inspect();

            $procurement = app(
                ProcurementQualityService::class
            )->inspect();

            $workforce = app(
                WorkforceOperationalMonitor::class
            )->inspect();

            return [
                'healthy' => $tracking['healthy']
                    && $workforce['healthy'],

                'tracking' => $tracking,
                'procurement' => $procurement,
                'workforce' => $workforce,
                'checked_at' => now('UTC')->toISOString(),
            ];
        }, 3);
    }
}