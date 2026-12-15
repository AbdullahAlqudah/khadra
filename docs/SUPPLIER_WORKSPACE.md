# Supplier Workspace

## Authorization

- Authenticated, active, email-verified account.
- Resolved operational partner workspace.
- Operational supplier activity.
- Individual owner or organization owner/manager.
- All product and order queries are supplier-profile scoped.

## Products

Supplier products have their own SKU, bilingual name,
currency, unit price, available quantity, minimum order,
lead time and lifecycle status.

Lifecycle: draft, active, archived.

Archiving preserves the record.

## Procurement

The supplier can view non-draft purchase orders assigned
to its supplier profile.

No purchase order status mutation or payment operation
is exposed by this module.

## Integration boundaries

Supplier products are supply offers, not marketplace listings.
Available quantity is supplier-declared availability, not
a warehouse stock ledger or reservation.

The optional product variant reference is reserved for
future approved catalog mapping.

RFQ, quotation acceptance, inventory reservations,
purchase-order fulfillment and settlement are not implemented
by this module.