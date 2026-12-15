# Supplier Quantity Movements

Supplier availability changes are recorded atomically
with product creation and updates.

## Movement types

- opening
- increase
- decrease

Each movement records the previous quantity, new quantity,
signed change, supply unit, actor and timestamp.

The supply unit cannot be changed after product creation.

Existing products are not assigned fabricated historical
movements. Their history starts with the next quantity change.

Movement history is accessible only through the authorized
supplier product scope.

This module is an availability audit trail. It does not
implement warehouse stock, inventory valuation, reservations,
goods receipt, purchase-order fulfillment or accounting.

No public movement mutation endpoint is provided.