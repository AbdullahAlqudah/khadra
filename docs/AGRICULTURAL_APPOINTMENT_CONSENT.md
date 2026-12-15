# Agricultural Appointment Consent

## Booking workflow

1. Administrator proposes an appointment.
2. Customer and assigned expert respond independently.
3. One approval leaves the appointment proposed.
4. Two approvals confirm the appointment.
5. A rejection from either participant declines it.
6. Final confirmation revalidates eligibility,
   membership and participant availability.

## Response history

Responses are stored in agricultural_appointment_responses.

Each appointment has at most one response per participant role.
Responses are recorded inside the booking transaction.

Existing confirmed appointments retain their original status.
Historical consent is not fabricated.

## Customer API

POST /api/v1/customer/agricultural-services/appointments/{appointment}/respond

Route name:
api.v1.customer.agricultural-services.appointments.respond

## Expert API

POST /api/v1/account/agricultural-appointments/{appointment}/respond

Route name:
api.v1.account.agricultural-appointments.respond

## Request payload

The decision field accepts confirmed or declined.

## Security

The booking manager resolves the authenticated participant role.
Unrelated users cannot submit consent.

Both response endpoints use the same booking manager.

All nine appointment routes require authentication,
active accounts and session security.

All three administrative routes preserve
super administrator authorization and two-factor security.

## Remaining work

- Frontend API and page integration.
- Notification delivery.
- Full appointment lifecycle audit.
- Database-backed end-to-end booking tests.
- Endpoint-specific participant role enforcement if required.
- Development database migration.
- Review existing proposed appointments during rollout.