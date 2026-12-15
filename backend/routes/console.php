<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


\Illuminate\Support\Facades\Artisan::command(
    'khadra:expire-approvals',
    function (): void {
        $count = app(
            \App\Shared\Services\Approvals\ApprovalExpirationService::class
        )->expire();

        $this->info(
            "Expired approval requests: {$count}"
        );
    }
)->purpose('Expire overdue approval requests');

\Illuminate\Support\Facades\Schedule::command(
    'khadra:expire-approvals'
)
    ->everyFiveMinutes()
    ->withoutOverlapping();


\Illuminate\Support\Facades\Artisan::command(
    'khadra:expire-verifications',
    function (): void {
        $result = app(
            \App\Modules\Identity\Verification\Services\VerificationExpirationService::class
        )->expire();

        foreach ($result as $type => $count) {
            $this->info("{$type}: {$count}");
        }
    }
)->purpose('Expire outdated verifications and qualifications');

\Illuminate\Support\Facades\Schedule::command('khadra:expire-stock-reservations')
    ->everyMinute()
    ->withoutOverlapping();

\Illuminate\Support\Facades\Schedule::command(
    'khadra:expire-verifications'
)
    ->everyFiveMinutes()
    ->withoutOverlapping();


\Illuminate\Support\Facades\Artisan::command(
    'khadra:expire-agricultural-appointments',
    function (): void {
        $count = app(
            \App\Modules\Services\Services\AppointmentExpirationService::class
        )->expire();

        $this->info(
            "Expired agricultural appointments: {$count}"
        );
    }
)->purpose('Expire overdue agricultural appointment proposals');

\Illuminate\Support\Facades\Schedule::command(
    'khadra:expire-agricultural-appointments'
)
    ->everyMinute()
    ->withoutOverlapping();


\Illuminate\Support\Facades\Artisan::command(
    'khadra:commerce-integrity {--strict}',
    function (): int {
        $report = app(
            \App\Modules\Commerce\Services\CommerceIntegrityAudit::class
        )->inspect();

        $this->line(
            json_encode(
                $report,
                JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
            )
        );

        if ($report['violations'] !== []) {
            $this->error('Commerce integrity violations detected.');

            return 1;
        }

        if (
            $this->option('strict')
            && $report['skipped'] !== []
        ) {
            $this->error('Some integrity checks were skipped.');

            return 1;
        }

        $this->info('Commerce integrity checks passed.');

        return 0;
    }
)->purpose('Inspect commerce data without modifying records');


\Illuminate\Support\Facades\Artisan::command(
    'khadra:commerce-reconcile',
    function (): int {
        $report = app(
            \App\Modules\Commerce\Services\CommerceFinancialReconciliation::class
        )->inspect();

        $this->line(json_encode(
            $report,
            JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
        ));

        if (!$report['healthy']) {
            $this->error('Commerce financial violations detected.');

            return 1;
        }

        $this->info('Commerce financial reconciliation passed.');

        return 0;
    }
)->purpose('Read-only financial reconciliation for marketplace transactions');


\Illuminate\Support\Facades\Artisan::command(
    'khadra:commerce-monitor',
    function (): int {
        $report = app(
            \App\Modules\Commerce\Services\CommerceFinancialMonitor::class
        )->monitor();

        $this->line(json_encode(
            $report,
            JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
        ));

        return $report['healthy'] ? 0 : 1;
    }
)->purpose('Monitor marketplace financial integrity');

\Illuminate\Support\Facades\Schedule::command(
    'khadra:commerce-monitor'
)->hourly()->withoutOverlapping();


\Illuminate\Support\Facades\Artisan::command(
    'khadra:inventory-integrity',
    function (): int {
        $report = app(
            \App\Modules\Inventory\Services\InventoryIntegrityAudit::class
        )->inspect();

        $this->line(json_encode(
            $report,
            JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
        ));

        if (!$report['healthy']) {
            \Illuminate\Support\Facades\Log::warning(
                'inventory.integrity_violation',
                ['violations' => $report['violations']]
            );

            return 1;
        }

        if ($report['warnings']['expired_held_reservations'] > 0) {
            \Illuminate\Support\Facades\Log::warning(
                'inventory.expired_reservations_pending',
                $report['warnings']
            );
        }

        return 0;
    }
)->purpose('Reconcile stock and procurement records without modifying them');

\Illuminate\Support\Facades\Schedule::command(
    'khadra:inventory-integrity'
)->hourly()->withoutOverlapping();

\Illuminate\Support\Facades\Artisan::command(
    'khadra:workforce-integrity',
    function () {
        $report = app(
            \App\Modules\Workforce\Services\WorkforceOperationalMonitor::class
        )->inspect();

        $this->line(json_encode(
            $report,
            JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
        ));

        if (!$report['healthy']) {
            \Illuminate\Support\Facades\Log::warning(
                'Workforce integrity requires attention.',
                [
                    'violations' => $report['violations'],
                    'skipped' => $report['skipped'],
                ]
            );

            return 1;
        }

        return 0;
    }
);

\Illuminate\Support\Facades\Schedule::command(
    'khadra:workforce-integrity'
)->hourly()->withoutOverlapping();

\Illuminate\Support\Facades\Artisan::command(
    'khadra:batch-allocation-integrity',
    function () {
        $report = app(
            \App\Modules\Inventory\Services\BatchAllocationMonitor::class
        )->inspect();

        $this->line(json_encode(
            $report,
            JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
        ));

        if ($report['status'] !== 'healthy') {
            \Illuminate\Support\Facades\Log::warning(
                'Batch allocation integrity requires review.',
                [
                    'violations' => $report['violations'],
                    'warnings' => $report['warnings'],
                ]
            );
        }

        return $report['healthy'] ? 0 : 1;
    }
);

\Illuminate\Support\Facades\Schedule::command(
    'khadra:batch-allocation-integrity'
)->hourly()->withoutOverlapping();

\Illuminate\Support\Facades\Artisan::command(
    'khadra:erp-readiness',
    function () {
        $report = app(
            \App\Modules\Inventory\Services\ErpReadinessService::class
        )->inspect();

        $this->line(json_encode(
            $report,
            JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
        ));

        return $report['healthy'] ? 0 : 1;
    }
);

\Illuminate\Support\Facades\Artisan::command(
    'khadra:erp-operations',
    function () {
        $report = app(
            \App\Modules\Inventory\Services\ErpOperationsService::class
        )->inspect();

        $this->line(json_encode(
            $report,
            JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
        ));

        return $report['healthy'] ? 0 : 1;
    }
);

\Illuminate\Support\Facades\Artisan::command(
    'khadra:monetization-integrity',
    function () {
        $report = app(
            \App\Modules\Finance\Services\MonetizationIntegrityService::class
        )->inspect();

        $this->line(json_encode(
            $report,
            JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
        ));

        if (!$report['healthy']) {
            \Illuminate\Support\Facades\Log::warning(
                'Monetization integrity violations',
                ['violations' => $report['violations']]
            );
        }

        return $report['healthy'] ? 0 : 1;
    }
);

\Illuminate\Support\Facades\Schedule::command(
    'khadra:monetization-integrity'
)->hourly()->withoutOverlapping();

\Illuminate\Support\Facades\Artisan::command(
    'khadra:subscriptions-expire',
    function () {
        $count = app(
            \App\Modules\Subscriptions\Services\SubscriptionExpiryService::class
        )->run();

        $this->info("Expired subscriptions: {$count}");

        return 0;
    }
);

\Illuminate\Support\Facades\Schedule::command(
    'khadra:subscriptions-expire'
)->everyMinute()->withoutOverlapping();


\Illuminate\Support\Facades\Artisan::command(
    'khadra:external-payments',
    function () {
        $report = app(
            \App\Modules\Commerce\Payments\ExternalPaymentMonitor::class
        )->inspect();

        $this->line(json_encode(
            $report,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
        ));

        return $report['stale_events'] > 0 ? 1 : 0;
    }
)->purpose('Inspect external payment events and reconciliation backlog');


\Illuminate\Support\Facades\Artisan::command(
    'khadra:transfer-monitor',
    function () {
        $report = app(
            \App\Modules\Commerce\Payments\TransferFinancialMonitor::class
        )->inspect();

        $this->line(json_encode(
            $report,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
        ));

        return $report['expired_order_transfers'] > 0 ? 1 : 0;
    }
)->purpose('Inspect transfer review and reconciliation backlog');


\Illuminate\Support\Facades\Artisan::command(
    'khadra:transfer-integrity',
    function () {
        $report = app(
            \App\Modules\Commerce\Payments\TransferIntegrityService::class
        )->inspect();

        $this->line(json_encode(
            $report,
            JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
        ));

        return $report['healthy'] ? 0 : 1;
    }
)->purpose('Audit payment transfer ownership and integrity');

\Illuminate\Support\Facades\Schedule::command(
    'khadra:transfer-integrity'
)->hourly()->withoutOverlapping();


\Illuminate\Support\Facades\Artisan::command(
    'khadra:wallet-integrity',
    function () {
        $report = app(
            \App\Modules\Finance\Wallet\WalletIntegrityService::class
        )->inspect();

        $this->line(json_encode(
            $report,
            JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
        ));

        return $report['healthy'] ? 0 : 1;
    }
)->purpose('Reconcile wallet accounting entries and balances');

\Illuminate\Support\Facades\Schedule::command(
    'khadra:wallet-integrity'
)->hourly()->withoutOverlapping();


\Illuminate\Support\Facades\Artisan::command(
    'khadra:financial-readiness',
    function () {
        $report = app(
            \App\Modules\Finance\Services\FinancialReadinessService::class
        )->inspect();

        $this->line(json_encode(
            $report,
            JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
        ));

        return $report['healthy'] ? 0 : 1;
    }
)->purpose('Inspect financial readiness without posting funds');

\Illuminate\Support\Facades\Schedule::command(
    'khadra:financial-readiness'
)->hourly()->withoutOverlapping();


\Illuminate\Support\Facades\Artisan::command(
    'khadra:wallet-history-audit',
    function () {
        $report = app(
            \App\Modules\Finance\Wallet\WalletHistoryAuditService::class
        )->inspect();

        $this->line(json_encode(
            $report,
            JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
        ));

        return $report['healthy'] ? 0 : 1;
    }
)->purpose('Replay wallet history and verify recorded balances');

\Illuminate\Support\Facades\Schedule::command(
    'khadra:wallet-history-audit'
)->daily()->withoutOverlapping();


\Illuminate\Support\Facades\Artisan::command(
    'khadra:erp-action-center',
    function () {
        $report = app(
            \App\Modules\Inventory\Services\ErpActionCenterService::class
        )->inspect();

        $this->line(json_encode(
            $report,
            JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
        ));

        return $report['healthy'] ? 0 : 1;
    }
)->purpose('Inspect actionable ERP operational findings');

\Illuminate\Support\Facades\Schedule::command(
    'khadra:erp-action-center'
)->hourly()->withoutOverlapping();


\Illuminate\Support\Facades\Artisan::command(
    'khadra:operations-workflow-audit',
    function () {
        $report = app(
            \App\Modules\Logistics\Services\OperationsWorkflowAudit::class
        )->inspect();

        $this->line(json_encode(
            $report,
            JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
        ));

        return $report['healthy'] ? 0 : 1;
    }
)->purpose('Audit equipment rentals, maintenance and logistics');

\Illuminate\Support\Facades\Schedule::command(
    'khadra:operations-workflow-audit'
)->hourly()->withoutOverlapping();


\Illuminate\Support\Facades\Artisan::command(
    'khadra:business-operations',
    function () {
        $report = app(
            \App\Modules\Inventory\Services\BusinessOperationsReport::class
        )->inspect();

        $this->line(json_encode(
            $report,
            JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
        ));

        return $report['healthy'] ? 0 : 1;
    }
)->purpose('Audit procurement quality and workforce operations');

\Illuminate\Support\Facades\Schedule::command(
    'khadra:business-operations'
)->hourly()->withoutOverlapping();


\Illuminate\Support\Facades\Schedule::command(
    'khadra:scan-private-media --limit=10'
)
    ->everyMinute()
    ->withoutOverlapping(30)
    ->when(fn () => filled(config('media.clamav_binary')))
    ->onFailure(function (): void {
        \Illuminate\Support\Facades\Log::warning(
            'Private media security scan failed.'
        );
    });
