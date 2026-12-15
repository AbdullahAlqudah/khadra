# ERP Procurement and Inventory Integration

## Implemented

- Shared receipt quantity validation.
- Actor-scoped goods receipt replay validation.
- Line-specific purchase receipt movement references.
- Transactional stock batch creation.
- Supplier batch number preservation.
- Generated internal batch reference when required.
- Batch-tracked transfer protection.
- Manual adjustment protection.
- Reserved operation key protection in manual adjustments.
- Receipt-to-order reconciliation.
- Receipt-to-stock movement reconciliation.
- Batch quantity and receipt scope reconciliation.
- Expired and expiring batch warnings.
- Missing historical batch warnings.
- Out-of-stock and fully reserved balance metrics.
- Overdue purchase order metrics.
- Existing inventory monitor mounted for Super Admin.

## Compatibility

Legacy purchase receipt movement references remain
supported by the reconciliation query.

No historical batch quantities are fabricated.
Existing receipt metadata without batch records
is reported for manual reconciliation.

No migrations or destructive database operations
are required by this batch.

## Remaining work

- Batch allocation during transfers and sales.
- FEFO allocation and expired-stock sale prevention.
- Supplier-level quality and delivery performance.
- Configurable reorder thresholds.
- Persistent reorder notification workflow.
- Database-backed receipt posting and replay fixtures.
- Independent concurrent transaction tests.
- Browser acceptance testing.

Batch warnings do not automatically write off inventory.
Tracked stock transfers are blocked until allocation
support is implemented.

This is not a complete batch-level inventory engine.