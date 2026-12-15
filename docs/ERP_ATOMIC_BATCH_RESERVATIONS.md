# Atomic Batch Reservations

## Batch 11.3C.2

StockService now calls BatchReservationService inside
its existing reservation transactions.

### Reservation

- Lock organization-scoped stock balance.
- Lock associated batch rows.
- Reconcile tracked quantity and existing allocations.
- Allocate available quantities using FEFO.
- Persist allocation rows.
- Record stock reservation movement.

### Consumption

- Lock balance and reservation.
- Validate allocation scope and quantity.
- Reject expired or unavailable batches.
- Protect quantities allocated to other reservations.
- Decrease individual batch quantities.
- Mark depleted batches.
- Resolve allocation records.
- Record stock consumption movement.

### Release and expiry

Allocation records are resolved without decreasing
physical batch quantities.

### Monitoring

Read-only super-admin API, hourly console monitoring,
bilingual React component and frontend utilities.

### Deployment and limitations

The allocation migration must be applied before the
updated StockService is used in any environment.

Historical unallocated tracked reservations cannot be
consumed until reconciled. Release and expiry remain
available.

Mixed tracked and untracked balances are rejected
during new batch reservation allocation.

Existing return, transfer, write-off and adjustment
workflows still require complete batch-aware integration.

The dashboard component is prepared but not mounted.

Current tests include transaction guards, monitoring,
route security and frontend presentation rules.
Full database-backed batch lifecycle and concurrency
fixtures remain required before production acceptance.

No historical allocations are fabricated.
No production payment or payroll changes.