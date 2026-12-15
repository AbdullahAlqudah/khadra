# Agricultural Appointment Lifecycle

## Admin integration

The existing agricultural operations page contains
the shared appointment workspace.

Administrators can propose appointments for accepted requests
and review participant responses.

Appointment mutations invalidate the administrative
operations query cache.

## Customer and expert consent

The existing dual-consent workflow remains authoritative.

Both participants must approve before an appointment
becomes confirmed.

## Automatic expiration

Command:

php artisan khadra:expire-agricultural-appointments

Scheduler frequency: every minute.

The expiration service processes requests in bounded chunks.

Each request is locked within a database transaction.

Existing synchronization rules cancel only overdue
proposed appointments.

Confirmed and completed appointments are not expired.

Repeated expiration runs are idempotent.

## Scheduler operation

Local development:

php artisan schedule:work

Production:

Configure the deployment scheduler to invoke
php artisan schedule:run every minute.

## Security

Existing authentication, authorization, participant validation
and administrator two-factor authentication remain unchanged.

## Remaining implementation

- Eligible expert selection instead of manual profile IDs.
- Appointment notifications.
- Dedicated persistent lifecycle audit trail.
- Database-backed end-to-end and concurrency tests.
- Browser acceptance testing.
- Development database migration verification.
- Production scheduler deployment.