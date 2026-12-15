# Agricultural Appointment Architecture

## Time model

- Store appointment timestamps in UTC.
- Require explicit timezone offsets at API boundaries.
- Display dates in the user's selected timezone.
- Minimum duration: 15 minutes.
- Maximum duration: 480 minutes.
- Adjacent appointments are allowed.

## Expert eligibility

Reuse ExpertEligibilityService.

An expert must have an active account, verified email,
eligible professional profile, valid qualification,
active primary specialization and the selected
consultation mode.

Self-assignment is prohibited.

Expert eligibility alone does not establish an employment
or contractual relationship with the service provider.

## Concurrency contract

Future persistence operations must run in a transaction.

Lock a stable expert or scheduling resource row before
checking existing appointments.

Use half-open time intervals:

existing_start < requested_end
AND existing_end > requested_start

All appointment writers must follow the same locking
protocol.

Frontend validation is advisory only.

## Lifecycle

Preserve the existing agricultural service request
and quotation lifecycle.

Appointment scheduling must not create invoices,
payments or financial settlements automatically.

## Current implementation

- AppointmentWindow value object.
- ExpertAssignmentEligibility resolver.
- Frontend validation and overlap rules.
- Unit tests.

## Pending integration

- Database persistence and foreign keys.
- Provider-expert contractual relationship.
- Transactional booking and conflict prevention.
- Administrative authorization.
- Expert acceptance and availability.
- Customer and expert appointment interfaces.
- Rescheduling and cancellation audit history.
- Database-backed concurrency tests.