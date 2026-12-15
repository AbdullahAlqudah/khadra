# KHADRA Monetization Core

## Implemented

- Commission basis point validation.
- Integer-safe commission calculation utility.
- Founding partner activity approval and license checks.
- Existing 90-day founding benefit preserved.
- Subscription calendar period policy.
- Duplicate pending subscription prevention.
- Expired activation replay protection.
- Snapshot-based subscription entitlement resolution.
- Customer-scoped entitlement API.
- Super-admin monetization integrity API.
- Hourly integrity monitoring.
- Bilingual customer and admin panel components.
- Backend and frontend regression tests.

## Business rules

- A founding benefit remains a 90-day commission waiver.
- Subscription access ends at the exact expiry boundary.
- Missing features grant no access.
- A zero feature limit grants no usage.
- A null feature limit represents unlimited usage.
- Conflicting active subscriptions deny entitlements.
- Existing subscription snapshots are not rewritten.

## Remaining integration

- Confirm feature codes and enforce them at actual business operations.
- Implement atomic quota usage where required.
- Mount subscription and finance panels in existing pages.
- Integrate verified paid subscription activation.
- Renewal, cancellation and expiry persistence.
- Revenue reporting, invoice integration and seller dashboards.
- Browser and payment acceptance testing.

No payment is fabricated or marked captured by this batch.