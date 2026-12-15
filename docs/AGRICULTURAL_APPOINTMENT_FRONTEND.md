# Agricultural Appointment Frontend

## Customer

Appointments appear inside agricultural service request details.

Customers can accept, decline or cancel appointments when
the current workflow allows the action.

## Expert

Assigned appointments appear in the expert management panel.

The workspace supports pagination, refresh, loading states,
API errors and independent participant consent.

## Shared workspace

AppointmentWorkspace supports customer, expert and admin scopes.

Admin proposal form is prepared but admin page integration
requires the next implementation step.

## Date handling

Input dates use the browser timezone.

API proposal dates use ISO timestamps without milliseconds
and include an explicit UTC offset.

Displayed dates use Asia/Amman.

## Security

Query keys include authenticated user identity.

Appointment queries use zero garbage collection time.

Server-side authorization remains authoritative.

Admin two-factor middleware is unchanged.

## Remaining work

- Admin page integration and eligible expert selector.
- Persistent lifecycle audit events.
- Notification delivery.
- Scheduled proposal expiration.
- Database-backed booking integration tests.
- Development database migration.
- Browser-based acceptance testing.