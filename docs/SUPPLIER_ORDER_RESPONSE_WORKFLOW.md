# Supplier Order Response Workflow

Supplier response states are separate from the buyer's
purchase order, goods receipt and accounting states.

## Workflow

Awaiting response -> Accepted -> Preparing -> Dispatched

Awaiting response -> Declined

Declining requires a reason.

A dispatched response may include a tracking reference.

Only issued orders with status ordered accept new responses.
Draft, cancelled, received and other order states do not.

Responses are stored as historical records. The service
locks the purchase order before validating and inserting
a new response.

Identical retries of the latest response do not create
duplicate records.

Supplier responses do not automatically change:

- Purchase order accounting status
- Warehouse quantities
- Supplier availability
- Goods receipt status
- Financial journals
- Payments or settlements

The buyer remains responsible for receipt confirmation.

Buyer-facing response management, notifications, RFQ and
authenticated cross-supplier integration tests remain pending.