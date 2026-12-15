# Agricultural Appointment Workflow Hardening

## Availability

Every participant is checked across both customer
and expert roles.

A proposed appointment stops reserving availability
when its start time is reached.

Expired proposals are cancelled when a replacement
proposal is successfully created.

Confirmed appointments are not automatically cancelled.

## Request consistency

Cancelling a service request cancels its active
appointments within the same database transaction.

An accepted quotation is required before proposing
an appointment.

Requests with appointment history cannot bypass
expert confirmation using legacy date scheduling.

## Frontend presentation

Appointment status labels support Arabic and English.

Dates are displayed in an explicit timezone.

Available UI actions depend on request state,
appointment state and actor scope.

Frontend presentation rules are not authorization.

## Remaining requirements

- Customer consent before final confirmation.
- Explicit proposal response deadline.
- Scheduled expiration processing.
- Persistent audit events.
- Database-backed booking and concurrency tests.
- Appointment management pages.
- Notifications and reminders.
- Development database deployment.

The expiration policy is covered by unit tests.
The SQL conflict implementation still requires
database-backed integration and concurrency testing.