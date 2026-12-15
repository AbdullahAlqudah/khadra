# KHADRA Operations Workflows

## Equipment

- Rental requests check maintenance conflicts.
- Rental confirmation checks maintenance and booking conflicts.
- Equipment handover checks availability and payment restrictions.
- Customers can cancel their own requested rentals.
- Free confirmed rentals may be cancelled.
- Paid confirmed rentals require a separate refund workflow.

## Maintenance

- Scheduling uses an equipment-level transaction lock.
- Scheduling rejects existing active rental conflicts.
- Duplicate maintenance dates are rejected.
- Completion validates the equipment maintenance state.

## Logistics

- Vehicle and driver eligibility is rechecked at dispatch.
- Inactive driver accounts cannot receive new assignments.
- Organization ownership is verified at dispatch.
- Existing delivery events can be inspected by super administrators.

## Monitoring

- Overlapping rentals.
- Maintenance conflicts.
- Duplicate assignments.
- Overdue returns, maintenance and dispatch.
- Expired driver licenses.

## Limitations

Maintenance dates are treated conservatively as whole-day
conflicts because maintenance duration is not modeled.

Availability checks are advisory and do not reserve equipment.

Paid rental confirmation remains disabled without verified payment.

Frontend availability and cancellation integration requires
completion within the existing customer rental workspace.

No real payments, automatic refunds or financial postings
are enabled by this batch.