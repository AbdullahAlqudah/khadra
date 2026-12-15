<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Workforce\Services\WorkforceOperationalMonitor;
use App\Modules\Commerce\Services\CommerceFinancialMonitor;
use Illuminate\Support\Facades\DB;

final class ErpReadinessService
{
    public function inspect(): array
    {
        return DB::transaction(function (): array {
            $reports = [
                'inventory' => app(
                    InventoryIntegrityAudit::class
                )->inspect(),

                'batch_allocations' => app(
                    BatchAllocationMonitor::class
                )->inspect(),

                'workforce' => app(
                    WorkforceOperationalMonitor::class
                )->inspect(),

                'commerce_finance' => app(
                    CommerceFinancialMonitor::class
                )->inspect(),
            ];

            $modules = [];
            $healthy = true;
            $hasWarnings = false;

            foreach ($reports as $name => $report) {
                $valid = ($report['healthy'] ?? false) === true;

                $warnings = $report['warnings'] ?? [];

                $warningCount = 0;

                foreach ($warnings as $value) {
                    if (is_numeric($value) && $value > 0) {
                        $warningCount += (int) $value;
                    }
                }

                $healthy = $healthy && $valid;
                $hasWarnings = $hasWarnings || $warningCount > 0;

                $modules[$name] = [
                    'healthy' => $valid,
                    'violation_types' => count(
                        $report['violations'] ?? []
                    ),
                    'warning_count' => $warningCount,
                ];
            }

            return [
                'healthy' => $healthy,
                'status' => !$healthy
                    ? 'attention_required'
                    : ($hasWarnings ? 'warning' : 'healthy'),
                'modules' => $modules,
                'reports' => $reports,
                'checked_at' => now('UTC')->toISOString(),
            ];
        }, 3);
    }
}