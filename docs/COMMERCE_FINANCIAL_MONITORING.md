# Commerce Financial Monitoring

The existing financial dashboard and reconciliation
service remain the source of financial information.

## Protected API

GET /api/v1/admin/finance/commerce-monitor

Requires authenticated active Super Admin,
session security and administrative two-factor
authentication.

The endpoint is read-only and returns aggregate
record counts and financial integrity violations.

## Scheduled monitoring

    php artisan khadra:commerce-monitor

The command runs hourly when Laravel's scheduler
is operational.

It records successful checks and detected violations
in the configured Laravel log.

It does not automatically repair transactions,
transfer funds or modify financial records.

## Frontend

CommerceFinancialMonitorPanel provides Arabic and
English presentation, loading and failure states,
record counts and detected violation summaries.

Record counts are not monetary balances.

## Operational requirements

- Configure the Laravel scheduler in production.
- Configure log collection and external alert delivery.
- Verify dashboard integration in the browser.
- Configure a real payment provider before launch.
- Complete transaction concurrency and adversarial tests.