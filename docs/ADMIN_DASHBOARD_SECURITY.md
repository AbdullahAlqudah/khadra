# KHADRA Admin Dashboard Security

## Authorization

The dashboard requires authentication, active account,
session security, administrative role, dashboard.admin
permission and administrative two-factor authentication.

Section authorization is enforced on the server.

| Section | Required permission for ordinary administrators |
|---|---|
| Users | users.view |
| Customers | customers.view |
| Organizations | organizations.view |
| Partners | partners.view |
| Verification | verifications.view |
| Experts | verifications.approve |
| Workforce | employees.view and organizations.view |

Super administrators require dashboard.admin and retain
access to all known dashboard sections.

## API Contract

Each section has an availability status:

- available
- restricted
- unavailable

Restricted sections are not queried.

Restricted or unavailable statistics return null rather
than fabricated zero values.

The frontend only renders explicitly available sections.

## Performance

Conditional aggregation replaces repeated count queries
within the same statistics category.

## Resilience

An unavailable internal organization does not disable
unrelated dashboard statistics.

The internal organization identifier is configurable.

## Accessibility

Charts include equivalent tabular data.

All verification statuses are represented.

Inconsistent distributions are not rendered as valid charts.

## Remaining Acceptance Requirements

- Verify permissions against the production permission matrix.
- Test authenticated HTTP requests with real role assignments.
- Test administrative two-factor authentication.
- Verify browser layouts in Arabic and English.
- Verify MariaDB execution plans on production-sized data.
- Verify reporting definitions against business requirements.