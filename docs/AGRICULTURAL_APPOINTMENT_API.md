# Agricultural Appointment API

## Administrative workflow

A super administrator proposes an appointment for an
accepted agricultural service request.

The assigned expert must be professionally eligible
and an active member of the provider organization.

The expert confirms or declines the proposal.

Confirmation schedules the underlying service request.

Cancellation of a confirmed appointment returns the
request to accepted without cancelling its quotation.

A replacement appointment may then be proposed.

## Concurrency

Request rows and participant user rows are locked
inside database transactions.

Participant locks are acquired in ascending ID order.

Both expert and customer availability are checked.

Only one proposed or confirmed appointment is allowed
per service request.

## Security

Administrative endpoints preserve existing 2FA and
super_admin middleware.

Customer reads are scoped to the request owner.

Expert reads and responses are scoped to the assigned
expert user.

Appointment responses expose public identifiers.

## API

Admin:
GET /admin/agricultural-services/requests/{record}/appointments
POST /admin/agricultural-services/requests/{record}/appointments
POST /admin/agricultural-services/appointments/{appointment}/cancel

Customer:
GET /customer/agricultural-services/requests/{record}/appointments
POST /customer/agricultural-services/appointments/{appointment}/cancel

Expert:
GET /account/agricultural-appointments
POST /account/agricultural-appointments/{appointment}/respond
POST /account/agricultural-appointments/{appointment}/cancel

## Timestamp contract

Send explicit numeric timezone offsets with whole seconds.

Example: 2027-01-01T12:00:00+03:00

Store UTC timestamps.

## Remaining work

- Frontend appointment management screens.
- Real database authorization and concurrency tests.
- Expert availability calendars.
- Proposal expiration and notifications.
- Customer consent for proposed appointment times.
- Cross-role scheduling conflict detection.
- Appointment audit events.
- Provider activity and license verification.
- Invoice and payment integration.

Legacy non-appointment service scheduling remains
available for backward compatibility.

Do not expose these routes in the development
environment until its appointment migration is applied.