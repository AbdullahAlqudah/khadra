# Agricultural Services Finalization

## Eligible expert selection

Administrators select experts from a searchable,
paginated directory rather than entering a ULID manually.

The directory filters by:

- Active account.
- Verified email.
- Active and verified expert profile.
- Public expert profile.
- Verified professional qualification.
- Active primary specialization.
- Requested consultation mode.
- Active membership in the service organization.
- Exclusion of the requesting customer.

The existing booking manager remains authoritative.

Expert eligibility and provider membership are checked
again when a proposal is submitted.

## Appointment conflicts

The existing booking manager locks participant rows
in deterministic order and checks overlapping bookings
inside a transaction.

The directory does not guarantee availability for
a particular time window.

## Lifecycle audit

Request-level cancellation and expiration now update
individual locked Eloquent models.

This dispatches appointment observers instead of
bypassing them through mass updates.

Expiration is classified using an explicit scoped
event context rather than inferred from console execution.

Expiration events are attributed to the system.

The context is restored after success or failure.

## Security

Expert directory and administrative audit endpoints
retain authentication, secure sessions, active-account
checks, super administrator authorization and 2FA.

No email addresses or internal user IDs are returned
by the expert directory.

## Verification still required

- Database-backed end-to-end booking scenarios.
- Actual concurrent requests against MariaDB.
- Notification ownership integration tests.
- Complete browser acceptance tests.
- Global notification navigation.
- Development database migrations.
- Production scheduler operation.

No historical audit events or test records are fabricated.