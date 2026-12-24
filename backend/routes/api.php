<?php

use App\Shared\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->name('api.v1.')
    ->group(function () {

        Route::get('/health', HealthController::class)
            ->middleware('throttle:60,1')
            ->name('health');

        require __DIR__ . '/identity.php';

        require __DIR__ . '/registration.php';

        require __DIR__ . '/account.php';

        require __DIR__ . '/organizations.php';

        require __DIR__ . '/profiles.php';

        require __DIR__ . '/partner-profiles.php';
        require __DIR__ . '/supplier-workspace.php';

        require __DIR__ . '/verification.php';

        require __DIR__ . '/verification-management.php';

        require __DIR__ . '/verification-admin.php';

        require __DIR__ . '/expert-profiles.php';

        require __DIR__ . '/approvals.php';

        require __DIR__ . '/approval-configuration.php';

        require __DIR__ . '/administrative-approvals.php';

        require __DIR__ . '/workspaces.php';
        require __DIR__ . '/workspace-operations.php';

        require __DIR__ . '/organization-administration.php';

        require __DIR__ . '/legal.php';

        require __DIR__ . '/authorization-scopes.php';

        require __DIR__ . '/organization-approvals.php';

        require __DIR__ . '/reference.php';

        require __DIR__ . '/admin-dashboard.php';

        require __DIR__ . '/admin-identity.php';

        require __DIR__ . '/admin-business.php';

        require __DIR__ . '/admin-workforce.php';

        require __DIR__ . '/admin-employees.php';

        require __DIR__ . '/admin-employee-assignments.php';

        require __DIR__ . '/admin-employee-documents.php';

        require __DIR__ . '/admin-employee-compensations.php';

        require __DIR__ . '/admin-workforce-shifts.php';

        require __DIR__ . '/admin-employee-schedules.php';

        require __DIR__ . '/admin-employee-attendance.php';

        require __DIR__ . '/admin-workforce-teams.php';

        require __DIR__ . '/admin-workforce-work-logs.php';

        require __DIR__ . '/catalog.php';
        require __DIR__ . '/catalog-media.php';

        require __DIR__ . '/admin-inventory.php';
    require __DIR__ . '/agriculture.php';
    require __DIR__ . '/agricultural-profiles.php';
    require __DIR__ . '/agricultural-encyclopedia.php';
    require __DIR__ . '/growing-advisor.php';
    require __DIR__ . '/artificial-intelligence.php';
    require __DIR__ . '/garden.php';
    require __DIR__ . '/agricultural-services.php';
    require __DIR__ . '/admin-projects.php';
    require __DIR__ . '/admin-finance.php';
    require __DIR__ . '/admin-commissions.php';
    require __DIR__ . '/marketplace-invoices.php';
    require __DIR__ . '/operations.php';
    require __DIR__ . '/customer-care.php';
    require __DIR__ . '/platform-management.php';
    require __DIR__ . '/unified-finance.php';
    require __DIR__ . '/admin-advanced-inventory.php';

        require __DIR__ . '/admin-procurement.php';

        require __DIR__ . '/marketplace.php';
    });
