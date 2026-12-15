# ERP Inventory and Procurement Integrity

## Existing systems retained

- Inventory items and warehouses.
- Stock balances and movements.
- Reservations and reservation expiration.
- Warehouse transfers.
- Purchase requests and approvals.
- Purchase orders and goods receipts.

## New protections

StockService uses the shared inventory balance rule.

InventoryIntegrityAudit compares stored balances
against recorded movements and held reservations.

It also checks organization boundaries, reservation
states and purchase order receipt quantities.

The movement reconciliation assumes opening balances
were recorded as stock movements, as required by the
existing stock service workflow.

Expired held reservations are operational warnings.

## Commands

    php artisan khadra:inventory-integrity

The command is scheduled hourly and does not repair
or modify inventory records.

## Protected API

GET /api/v1/admin/inventory/integrity

Super Admin, authenticated session and administrative
two-factor authentication are required.

## Frontend

InventoryIntegrityPanel is prepared for integration
with the existing administrative inventory page.

## Remaining work

- Mount the panel in the existing inventory dashboard.
- Reconcile purchase receipt lines with stock movements.
- Review transfer request-key scope and replay protection.
- Review batch and expiry traceability.
- Review reorder alerts and supplier performance.
- Add adversarial database and concurrency tests.
- Complete browser acceptance testing.