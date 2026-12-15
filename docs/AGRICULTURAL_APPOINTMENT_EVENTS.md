# Agricultural Appointment Events and Notifications

## Persistence

Two tables provide appointment event history
and recipient-scoped notifications.

- agricultural_appointment_events
- agricultural_appointment_notifications

## Transactional guarantees

Participant response events are written inside
the existing consent transaction.

Notification rows are created in the same transaction.

A repeated identical consent does not create
another response event.

No historical events are fabricated.

## Notification endpoints

GET /api/v1/account/agricultural-appointment-notifications

POST /api/v1/account/agricultural-appointment-notifications/{notification}/read

POST /api/v1/account/agricultural-appointment-notifications/read-all

All notification queries are scoped to the authenticated user.

## Frontend

Customer and expert notification panels support:

- Arabic and English.
- Unread count.
- Unread filtering.
- Pagination.
- Mark as read.
- Mark all as read.
- Thirty-second refresh.
- User-specific query cache keys.

## Remaining integration

The event recorder currently records participant consent events.

Proposal, final confirmation, cancellation, expiration and
completion events still require integration into their
respective transactional lifecycle operations.

The inbox provides in-app notifications only.

Email, SMS and external push delivery are not implemented.

Eligible expert selection, admin audit viewing, database-backed
authorization tests, concurrency tests and browser acceptance
testing remain outstanding.