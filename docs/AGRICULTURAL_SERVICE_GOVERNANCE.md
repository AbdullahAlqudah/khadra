# KHADRA Agricultural Service Governance

## Provider eligibility

Public services require an active, verified,
non-deleted organization.

Provider eligibility is checked when:

- Publishing an active service.
- Creating a service request.
- Issuing a quotation.
- Accepting a quotation.
- Scheduling or starting a service.

Historical requests remain accessible to authorized actors.

Organization eligibility is a baseline, not proof of
professional licensing or individual expert qualification.

## Request lifecycle

requested -> quoted -> accepted -> scheduled
-> in_progress -> completed

Customer cancellation is allowed from requested or quoted.

An offered quotation can be superseded before acceptance.

Accepted quotations remain historical commercial records.

## Financial validation

Currencies must exist in the central currencies table
and be active when issuing or accepting quotations.

Amounts must respect currency precision.

No payment, invoice, commission or settlement is generated
by quotation acceptance alone.

## Scheduling

Services cannot start before their scheduled date.

The current date-only scheduling mechanism does not
guarantee conflict-free expert appointments.

## Security

Existing authenticated routes, ownership checks,
administrative permissions and 2FA remain unchanged.

## Pending implementation

- Provider activity and license verification.
- Expert assignment and eligibility revalidation.
- Appointment slots and concurrency-safe conflict detection.
- Lifecycle audit history.
- Customer and provider workspaces.
- Cancellation after acceptance and dispute policies.
- Invoice, payment and settlement integration.
- Database-backed authorization and concurrency tests.