# KHADRA Financial Control Center

## MEGA44

- Currency-separated payable reporting.
- Organization and order scope validation.
- Pending payment amounts remain separate from confirmed balances.
- Recorded invoice and credit note monitoring.
- Seller settlement review queue.
- External transfer follow-up queue.
- Procurement document navigation.
- Independent payment review remains authoritative.
- Payable state checks before new payment submissions.

## Important limitations

Aging is based on payable creation, not contractual due dates.

Recorded marketplace documents and sandbox settlements
are not recognized production revenue.

The settlement queue identifies candidates for review;
the existing settlement service remains authoritative.

No live accounting posting, gateway payment, wallet funding,
withdrawal or payout capability is enabled.

No new database migrations are required.