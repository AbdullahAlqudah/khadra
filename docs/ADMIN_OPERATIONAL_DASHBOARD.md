# KHADRA Administrative Operational Dashboard

## Purpose

Support administrative monitoring using real platform statistics.

## Operational KPIs

| Metric | Numerator | Denominator |
|---|---|---|
| Active user rate | Active users | Total users |
| Organization verification rate | Verified organizations | Total organizations |
| Partner activation rate | Active partners | Total partners |
| Activity approval rate | Approved activities | Total activities |

## Business Rules

- Zero denominators produce unavailable rates.
- Missing data is not converted into zero.
- Invalid or inconsistent counts are not displayed as valid rates.
- Different entity counts must not be added into a misleading total.
- Pending status does not automatically mean an entity is eligible for activation.
- Verification and activation remain separate business operations.
- Management links respect existing frontend permission conditions.
- Backend authorization remains authoritative.
- No financial, historical or SLA metrics are fabricated.

## UX and Accessibility

- Arabic and English support.
- Responsive KPI cards.
- Native accessible progress elements.
- Keyboard focus indicators.
- Reduced-motion support.
- Clear unavailable-data states.
- Direct links to existing management modules.

## Remaining Work

- Backend authorization audit for aggregate dashboard data.
- Filtered work-queue destinations.
- Historical KPI snapshots.
- SLA-based operational priorities.
- Browser and end-to-end acceptance testing.
- Real financial and marketplace analytics.
## Client Data Integrity

- Dashboard query keys are isolated by authenticated account,
  roles and permissions.
- Inactive dashboard query cache entries are removed.
- Dashboard statistics are refreshed when the page is mounted.
- Invalid count types and unsafe integers are rejected.
- Invalid timestamps are rendered as unavailable.
- Missing values are never represented as confirmed zero counts.
- Client-side isolation is not a substitute for backend authorization.
- Server-side aggregate permission enforcement remains an acceptance requirement.