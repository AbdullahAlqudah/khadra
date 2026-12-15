# Agricultural Appointment Lifecycle Audit

## Observer integration

AgriculturalAppointmentObserver records appointment
creation and status changes made through Eloquent
model events.

Lifecycle changes require an active database transaction.

Audit events and recipient notifications are written
inside the same transaction.

## Supported model events

- Appointment proposal.
- Appointment confirmation.
- Appointment decline.
- Appointment cancellation.
- Appointment completion.

Participant consent events remain recorded by
AppointmentConsentService.

## Expiration

Overdue proposals cancelled through model events
during an unauthenticated console operation may
be classified as expired.

Explicit expiration events still require integration
with the expiration service.

## Important limitation

Eloquent mass updates and raw query builder updates
do not dispatch individual model events.

All appointment synchronization and completion paths
must be reviewed before claiming complete lifecycle
audit coverage.

## Administrative history

GET /api/v1/admin/agricultural-appointment-audit/{appointment}

The endpoint requires:

- Authentication.
- Active account.
- Session security.
- Super administrator role.
- Two-factor authentication.
- Sensitive no-cache middleware.

Audit history is read-only and paginated.

The administrative appointment workspace displays
a collapsible event history.

## Remaining verification

- Database-backed lifecycle event tests.
- Notification delivery and recipient isolation tests.
- Explicit expiration event classification.
- Bulk update audit integration.
- Eligible expert selector.
- Concurrent booking tests.
- Development database migration.
- Browser acceptance testing.

No historical audit events are fabricated.