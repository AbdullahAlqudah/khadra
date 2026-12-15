# Workforce Operational Monitoring

## Batch 11.3B

- Compensation period validation integration.
- Existing overlap checks retained.
- Historical compensation overlap inspection.
- Workforce operational metrics.
- Super-admin-only read-only API.
- Existing session and 2FA security retained.
- Hourly integrity monitoring.
- FEFO database-backed allocation planning.
- Organization-scoped stock balance locking.

## FEFO safety

The planner does not post stock movements.
It does not create reservations or change batch quantities.

Balances with reservations or inconsistent batch totals
are rejected until allocation reconciliation is supported.

Allocation plans are snapshots, not committed allocations.
They must be recalculated under locks before posting.

## Outstanding work

- Batch reservation persistence.
- Atomic batch consumption and movement posting.
- Batch-aware returns and transfers.
- Payroll and leave workflows.
- Workforce dashboard mounting and browser validation.

No new database migrations are introduced.