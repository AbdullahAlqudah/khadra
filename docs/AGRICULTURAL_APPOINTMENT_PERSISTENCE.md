# Agricultural Appointment Persistence

## Database

Table: agricultural_service_appointments

References:
- agricultural_service_requests
- users (expert)
- users (creator)

Organization and customer ownership are derived from
the original service request and service.

Internal identifiers are hidden from model serialization.

## Provider eligibility

The expert must have an active organization membership
and independently satisfy professional eligibility rules.

Membership does not establish an employment contract.

Independent contractors require a separate explicit
contractual authorization workflow.

## Lifecycle

proposed -> confirmed / declined / cancelled
confirmed -> completed / cancelled

Terminal records remain available for historical review.

Proposed and confirmed appointments reserve time.

## Concurrency

Every scheduling writer must lock the expert user row
before checking availability and retain the lock until
the appointment transaction commits.

Customer and service request conflicts must also be
checked by the orchestration service.

Use consistent lock ordering and transaction retries.

## Scope

This batch implements persistence and domain primitives.

No booking endpoints are exposed yet.

Pending:
- Transactional appointment orchestration.
- Expert acceptance and proposal expiration.
- Customer approval and cancellation.
- Service lifecycle synchronization.
- Audit events.
- Authorization and database-backed concurrency tests.
- Frontend integration.