# Stock Batch Allocation Persistence

## Batch 11.3C.1

Introduces the persistence foundation for allocating
stock reservations to individual inventory batches.

- Reservation and batch foreign keys.
- Unique reservation/batch allocation identity.
- Held, consumed, released and expired states.
- Allocation quantity validation rules.
- Read-only allocation integrity inspection.
- Scope, status and quantity reconciliation.

## Safety

No existing reservations are backfilled.
No historical allocations are fabricated.
No stock quantities are changed by the migration.

Existing tracked-stock protections remain active.

## Outstanding integration

- Atomic allocation during reservation creation.
- Batch-aware consumption and release.
- Expiry validation during consumption.
- Concurrency and rollback tests.
- Batch-aware returns, transfers and inventory documents.
- Database-level quantity and cross-balance constraints.

The allocation table is not yet used by StockService.
The integrity audit is not yet scheduled or exposed by API.